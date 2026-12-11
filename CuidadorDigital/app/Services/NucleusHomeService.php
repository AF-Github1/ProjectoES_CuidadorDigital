<?php

namespace App\Services;

use App\Enums\DeviceStatus;
use App\Enums\DoseStatus;
use App\Enums\MedicationStatus;
use App\Enums\UserRole;
use App\Models\DoseLog;
use App\Models\Medication;
use App\Models\Nucleus;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class NucleusHomeService
{
    public function __construct(
        private readonly ScheduleService $scheduleService,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function buildViewModel(Nucleus $nucleus, User $viewer): array
    {
        $nucleus->loadMissing(['patient', 'config', 'members.user']);

        $now = now();
        $todayDoses = $this->scheduleService->materializeForDate($nucleus, $now);

        $interval = $nucleus->config?->notification_interval_minutes ?? 10;
        $retries = $nucleus->config?->notification_retries ?? 3;
        $missedAfterMinutes = max(1, $interval * $retries);

        [$heroState, $heroDose, $nextDose, $overdueMinutes] = $this->resolveHeroState(
            $todayDoses,
            $now,
            $missedAfterMinutes
        );

        $stockAlerts = $nucleus->medications()
            ->whereIn('status', [MedicationStatus::OutOfStock->value, MedicationStatus::LowStock->value])
            ->orderByRaw("CASE WHEN status = 'out_of_stock' THEN 0 ELSE 1 END")
            ->orderBy('total_quantity')
            ->get();

        $patient = $nucleus->patient;
        $patientFirstName = $patient ? Str::before($patient->name, ' ') : $nucleus->name;
        $caregiverFirstNames = $nucleus->members
            ->filter(fn ($member) => $member->user && $member->user->role === UserRole::Caregiver)
            ->map(fn ($member) => Str::before($member->user->name, ' '))
            ->unique()
            ->values();

        $avisos = $this->buildAvisos($nucleus, $viewer, $heroState, $stockAlerts, $caregiverFirstNames);
        $patientStatus = $this->buildPatientStatus($nucleus, $patient, $patientFirstName);

        $doseRows = $todayDoses->map(function (DoseLog $dose) use ($now): array {
            [$badgeLabel, $badgeTone] = match (true) {
                $dose->status === DoseStatus::Confirmed => ['✓ Tomado', 'brand'],
                $dose->status === DoseStatus::Missed => ['Não tomado', 'danger'],
                $dose->scheduled_for->lte($now) => ['Pendente', 'warning'],
                default => ['Mais tarde', 'muted'],
            };

            return [
                'model' => $dose,
                'time' => $dose->scheduled_for->format('H:i'),
                'medication_name' => $dose->medication?->name ?? 'Medicamento',
                'dose_text' => $this->formatDoseText($dose),
                'badge_label' => $badgeLabel,
                'badge_tone' => $badgeTone,
            ];
        });

        return [
            'greeting' => $this->greetingForHour((int) $now->format('G')),
            'viewerFirstName' => Str::before($viewer->name, ' '),
            'patientFirstName' => $patientFirstName,
            'heroState' => $heroState,
            'heroDose' => $heroDose,
            'heroDoseText' => $heroDose ? $this->formatDoseText($heroDose) : null,
            'nextDose' => $nextDose,
            'overdueMinutes' => $overdueMinutes,
            'stockAlerts' => $stockAlerts,
            'avisos' => $avisos,
            'patientStatus' => $patientStatus,
            'doseRows' => $doseRows,
            'membership' => $viewer->membershipFor($nucleus),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function buildTodaySnapshot(Nucleus $nucleus): array
    # criação de snapshot actual do estado dos regimes e notificações
    {
        $nucleus->loadMissing('config');
        $doses = $this->scheduleService->materializeForDate($nucleus, now());

        return [
            'nucleus_id' => $nucleus->id,
            'nucleus_name' => $nucleus->name,
            'synced_at' => now()->toIso8601String(),
            'notification_interval_minutes' => $nucleus->config?->notification_interval_minutes ?? 10,
            'doses' => $doses->map(fn (DoseLog $dose): array => [
                'id' => $dose->id,
                'medication_name' => $dose->medication?->name ?? 'Medicamento',
                'dose' => $this->formatDoseText($dose),
                'scheduled_for' => $dose->scheduled_for->toIso8601String(),
                'time' => $dose->scheduled_for->format('H:i'),
                'status' => $dose->status->value,
                'confirm_url' => route('doses.confirm', $dose, false),
            ])->values()->all(),
        ];
    }

    /**
     * @param  Collection<int, DoseLog>  $doses
     * @return array{0: string, 1: ?DoseLog, 2: ?DoseLog, 3: int}
     */
    private function resolveHeroState(Collection $doses, CarbonInterface $now, int $missedAfterMinutes): array
    {
        if ($doses->isEmpty()) {
            return ['empty', null, null, 0];
        }

        $missed = $doses->first(function (DoseLog $dose) use ($now, $missedAfterMinutes): bool {
            if ($dose->status === DoseStatus::Missed) {
                return true;
            }

            return $dose->status === DoseStatus::Pending
                && $dose->scheduled_for->lte($now->copy()->subMinutes($missedAfterMinutes));
        });

        if ($missed !== null) {
            $minutes = max(1, (int) $missed->scheduled_for->diffInMinutes($now));
            $next = $doses->first(fn (DoseLog $d) => $d->id !== $missed->id && $d->status === DoseStatus::Pending && $d->scheduled_for->gt($now));

            return ['missed', $missed, $next, $minutes];
        }

        $delayed = $doses->first(function (DoseLog $dose) use ($now): bool {
            return $dose->status === DoseStatus::Pending
                && $dose->scheduled_for->lte($now->copy()->subMinute());
        });

        if ($delayed !== null) {
            $minutes = max(1, (int) $delayed->scheduled_for->diffInMinutes($now));
            $next = $doses->first(fn (DoseLog $d) => $d->id !== $delayed->id && $d->status === DoseStatus::Pending && $d->scheduled_for->gt($now));

            return ['delayed', $delayed, $next, $minutes];
        }

        $recentConfirmed = $doses
            ->filter(fn (DoseLog $d) => $d->status === DoseStatus::Confirmed && $d->consumed_at !== null && $d->consumed_at->gte($now->copy()->subMinutes(30)))
            ->sortByDesc('consumed_at')
            ->first();

        $nextPending = $doses->first(fn (DoseLog $d) => $d->status === DoseStatus::Pending);

        if ($recentConfirmed !== null && ($nextPending === null || $nextPending->scheduled_for->gt($now->copy()->addMinutes(15)))) {
            return ['confirmed', $recentConfirmed, $nextPending, 0];
        }

        if ($nextPending !== null) {
            return ['due_now', $nextPending, $doses->first(fn (DoseLog $d) => $d->id !== $nextPending->id && $d->status === DoseStatus::Pending), 0];
        }

        $latestConfirmed = $doses
            ->filter(fn (DoseLog $d) => $d->status === DoseStatus::Confirmed)
            ->sortByDesc('consumed_at')
            ->first();

        if ($latestConfirmed !== null) {
            return ['confirmed', $latestConfirmed, null, 0];
        }

        return ['empty', null, null, 0];
    }

    /**
     * @param  Collection<int, Medication>  $stockAlerts
     * @param  Collection<int, string>  $caregiverFirstNames
     * @return list<array{tone: string, text: string}>
     */
    private function buildAvisos(
        Nucleus $nucleus,
        User $viewer,
        string $heroState,
        Collection $stockAlerts,
        Collection $caregiverFirstNames,
    ): array {
        $avisos = [];

        if ($viewer->isPatient()) {
            if (($heroState === 'missed' || $heroState === 'delayed' || $stockAlerts->isNotEmpty()) && $caregiverFirstNames->isNotEmpty()) {
                $namesList = $this->joinPortugueseList($caregiverFirstNames->all());
                $avisos[] = [
                    'tone' => $heroState === 'missed' ? 'danger' : 'warning',
                    'text' => "Os seus cuidadores já foram avisados: {$namesList}",
                ];
            }

            return $avisos;
        }

        foreach ($stockAlerts as $med) {
            $qty = rtrim(rtrim(number_format($med->total_quantity, 2, '.', ''), '0'), '.');
            $avisos[] = [
                'tone' => $med->status === MedicationStatus::OutOfStock ? 'danger' : 'warning',
                'text' => $med->status === MedicationStatus::OutOfStock
                    ? "O medicamento {$med->name} está sem stock."
                    : "O stock de {$med->name} está baixo: {$qty} {$med->unit_type} restantes.",
            ];
        }

        $unresolvedAlerts = $nucleus->notifications()
            ->alerts()
            ->unresolved()
            ->latest('occurred_at')
            ->limit(3)
            ->get();

        foreach ($unresolvedAlerts as $alert) {
            if (! collect($avisos)->contains(fn ($a) => $a['text'] === $alert->message)) {
                $avisos[] = [
                    'tone' => $alert->severity->value === 'critical' ? 'danger' : 'warning',
                    'text' => $alert->message,
                ];
            }
        }

        return array_slice($avisos, 0, 5);
    }

    /**
     * @return array<string, mixed>
     */
    private function buildPatientStatus(Nucleus $nucleus, ?User $patient, string $patientFirstName): array
    {
        $primaryConfig = $nucleus->metricConfigs()
            ->where('is_active', true)
            ->orderByRaw("CASE WHEN metric_type LIKE '%Oxig%' THEN 0 ELSE 1 END")
            ->orderBy('id')
            ->first();

        $latestMetric = $primaryConfig
            ? $primaryConfig->records()->latest('recorded_at')->first()
            : $nucleus->metricRecords()->with('metricConfig')->latest('recorded_at')->first();

        $metricSummary = null;
        if ($latestMetric !== null) {
            $val = rtrim(rtrim(number_format($latestMetric->value, 2, '.', ''), '0'), '.');
            $metricSummary = [
                'label' => $primaryConfig?->metric_type ?? $latestMetric->metricConfig?->metric_type ?? 'Métrica',
                'value' => "{$val}{$latestMetric->unit}",
                'is_irregular' => $latestMetric->is_irregular,
                'status_text' => $latestMetric->is_irregular ? 'alerta' : 'normal',
            ];
        }

        $latestLocation = $nucleus->locationRecords()
            ->with('location')
            ->latest('recorded_at')
            ->first();

        [$deviceLabel, $deviceTone] = match ($nucleus->device_status) {
            DeviceStatus::Online => ['Ligado', 'brand'],
            DeviceStatus::Offline => ['Sem sinal', 'danger'],
            default => ['Sem registo', 'muted'],
        };

        return [
            'patient_first_name' => $patientFirstName,
            'phone' => $patient?->phone,
            'metric' => $metricSummary,
            'location' => $latestLocation?->location?->location_name ?? 'Sem registo',
            'device_label' => $deviceLabel,
            'device_tone' => $deviceTone,
        ];
    }

    private function formatDoseText(DoseLog $dose): string
    {
        $pivotQty = null;
        if ($dose->consumed_dose === null && $dose->schedule_id !== null && $dose->medication_id !== null) {
            $pivotQty = DB::table('medication_schedules')
                ->where('schedule_id', $dose->schedule_id)
                ->where('medication_id', $dose->medication_id)
                ->value('dose_quantity');
        }

        $qty = $dose->consumed_dose ?? $pivotQty ?? $dose->medication?->dosage_quantity ?? 1.0;
        $formatted = rtrim(rtrim(number_format((float) $qty, 2, '.', ''), '0'), '.');
        $unit = $dose->medication?->unit_type ?? 'unidades';

        return "{$formatted} {$unit}";
    }

    private function greetingForHour(int $hour): string
    {
        if ($hour < 12) {
            return 'Bom dia';
        }

        if ($hour < 20) {
            return 'Boa tarde';
        }

        return 'Boa noite';
    }

    /**
     * @param  list<string>  $items
     */
    private function joinPortugueseList(array $items): string
    {
        $count = count($items);
        if ($count === 0) {
            return '';
        }
        if ($count === 1) {
            return $items[0];
        }

        $last = array_pop($items);

        return implode(', ', $items).' e '.$last;
    }
}
