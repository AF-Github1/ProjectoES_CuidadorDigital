<?php

namespace App\Services;

use App\Enums\DoseStatus;
use App\Enums\NotificationSeverity;
use App\Enums\NotificationStatus;
use App\Enums\NotificationType;
use App\Events\DoseConfirmedEvent;
use App\Events\LowStockDetectedEvent;
use App\Events\OutOfStockDetectedEvent;
use App\Exceptions\DomainException;
use App\Models\DoseLog;
use App\Models\Medication;
use App\Models\Nucleus;
use App\Models\NucleusNotification;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ConsumptionService
{
    public function __construct(
        private readonly ScheduleService $scheduleService,
    ) {}

    public function confirmDose(DoseLog $doseLog, User $actor, ?float $consumedDose = null): DoseLog
    {
        $confirmedLog = DB::transaction(function () use ($doseLog, $actor, $consumedDose): DoseLog {
            $lockedLog = DoseLog::query()
                ->whereKey($doseLog->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedLog->status === DoseStatus::Confirmed) {
                return $lockedLog;
            }

            $medication = Medication::query()
                ->whereKey($lockedLog->medication_id)
                ->lockForUpdate()
                ->firstOrFail();

            $pivotDose = DB::table('medication_schedules')
                ->where('schedule_id', $lockedLog->schedule_id)
                ->where('medication_id', $medication->id)
                ->value('dose_quantity');

            $dose = $consumedDose ?? (float) ($pivotDose ?? $medication->dosage_quantity);

            $medication->total_quantity = max(0.0, round($medication->total_quantity - $dose, 2));
            $medication->status = $medication->computeStatus();
            $medication->save();

            $lockedLog->forceFill([
                'status' => DoseStatus::Confirmed,
                'consumed_dose' => $dose,
                'consumed_at' => now(),
                'confirmed_by' => $actor->id,
            ])->save();

            NucleusNotification::query()
                ->where('dose_log_id', $lockedLog->id)
                ->whereIn('event_type', [
                    NotificationType::DoseDue->value,
                    NotificationType::DoseReminder->value,
                    NotificationType::DoseMissed->value,
                ])
                ->where('status', '!=', NotificationStatus::Resolved->value)
                ->update([
                    'status' => NotificationStatus::Resolved->value,
                    'resolved_at' => now(),
                    'resolved_by' => $actor->id,
                ]);

            $nucleus = $lockedLog->nucleus()->with('patient')->first();
            $patientFirstName = $nucleus?->patient
                ? Str::before($nucleus->patient->name, ' ')
                : Str::before($actor->name, ' ');

            NucleusNotification::create([
                'nucleus_id' => $lockedLog->nucleus_id,
                'schedule_id' => $lockedLog->schedule_id,
                'dose_log_id' => $lockedLog->id,
                'event_type' => NotificationType::DoseConfirmed,
                'severity' => NotificationSeverity::Info,
                'occurred_at' => now(),
                'message' => "{$patientFirstName} tomou {$medication->name} das {$lockedLog->scheduled_for->format('H:i')}",
                'status' => NotificationStatus::Unread,
            ]);

            DoseConfirmedEvent::dispatch($lockedLog, $actor);

            if ($medication->total_quantity <= 0.0) {
                NucleusNotification::create([
                    'nucleus_id' => $medication->nucleus_id,
                    'event_type' => NotificationType::OutOfStock,
                    'severity' => NotificationSeverity::Critical,
                    'occurred_at' => now(),
                    'message' => "Sem stock disponível para {$medication->name}.",
                    'status' => NotificationStatus::Pending,
                ]);

                OutOfStockDetectedEvent::dispatch($medication);
            } elseif ($medication->total_quantity <= $medication->min_quantity) {
                $remaining = rtrim(rtrim(number_format($medication->total_quantity, 2, '.', ''), '0'), '.');

                NucleusNotification::create([
                    'nucleus_id' => $medication->nucleus_id,
                    'event_type' => NotificationType::LowStock,
                    'severity' => NotificationSeverity::Warning,
                    'occurred_at' => now(),
                    'message' => "Stock baixo para {$medication->name} ({$remaining} {$medication->unit_type} restantes).",
                    'status' => NotificationStatus::Pending,
                ]);

                LowStockDetectedEvent::dispatch($medication);
            }

            return $lockedLog;
        });

        Cache::forget("dashboard:nucleus:{$confirmedLog->nucleus_id}");

        Log::info('dose.confirmed', [
            'nucleus_id' => $confirmedLog->nucleus_id,
            'dose_log_id' => $confirmedLog->id,
            'medication_id' => $confirmedLog->medication_id,
            'confirmed_by' => $actor->id,
            'consumed_dose' => $confirmedLog->consumed_dose,
        ]);

        return $confirmedLog->fresh(['medication', 'schedule', 'confirmedBy']);
    }

    public function confirmScheduleConsumption(
        Nucleus $nucleus,
        Schedule $schedule,
        User $actor,
        ?int $medicationId = null,
        ?int $doseLogId = null,
        ?float $consumedDose = null,
    ): DoseLog {
        if ($doseLogId !== null) {
            $doseLog = DoseLog::query()
                ->where('nucleus_id', $nucleus->id)
                ->where('schedule_id', $schedule->id)
                ->findOrFail($doseLogId);

            return $this->confirmDose($doseLog, $actor, $consumedDose);
        }

        $todayLogs = $this->scheduleService->materializeForDate($nucleus, now());

        $candidate = $todayLogs
            ->where('schedule_id', $schedule->id)
            ->when($medicationId !== null, fn ($collection) => $collection->where('medication_id', $medicationId))
            ->firstWhere('status', DoseStatus::Pending)
            ?? $todayLogs
                ->where('schedule_id', $schedule->id)
                ->when($medicationId !== null, fn ($collection) => $collection->where('medication_id', $medicationId))
                ->first();

        if ($candidate === null) {
            throw new class('Não existe nenhuma toma agendada para este regime hoje.') extends DomainException {};
        }

        return $this->confirmDose($candidate, $actor, $consumedDose);
    }
}
