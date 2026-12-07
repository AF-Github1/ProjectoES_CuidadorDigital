<?php

namespace App\Services;

use App\Enums\DoseStatus;
use App\Exceptions\NucleusPermissionException;
use App\Models\DoseLog;
use App\Models\Medication;
use App\Models\Nucleus;
use App\Models\Schedule;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ScheduleService
{
    public function __construct(
        private readonly MedicationPackageService $packageService,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(Nucleus $nucleus, array $data): Schedule
    {
        $schedule = DB::transaction(function () use ($nucleus, $data): Schedule {
            $weekDays = $this->normalizeWeekDays($data['week_days']);
            $timesToTake = $this->normalizeTimes($data['times_to_take']);

            $schedule = Schedule::create([
                'nucleus_id' => $nucleus->id,
                'label' => $data['label'] ?? null,
                'times_to_take' => $timesToTake,
                'week_days' => $weekDays,
                'start_date' => $data['start_date'] ?? now()->toDateString(),
                'end_date' => $data['end_date'] ?? null,
                'is_active' => $data['is_active'] ?? true,
            ]);

            $this->syncMedications($nucleus, $schedule, $data['medication_ids'], $data['dose_quantities'] ?? []);

            return $schedule->load('medications');
        });

        $this->materializeForDate($nucleus, now());
        $this->invalidateCache($nucleus->id);

        Log::info('schedule.created', [
            'nucleus_id' => $nucleus->id,
            'schedule_id' => $schedule->id,
        ]);

        return $schedule;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Schedule $schedule, array $data): Schedule
    {
        $nucleus = $schedule->nucleus;

        $updated = DB::transaction(function () use ($nucleus, $schedule, $data): Schedule {
            $attributes = [];

            if (array_key_exists('label', $data)) {
                $attributes['label'] = $data['label'];
            }
            if (array_key_exists('times_to_take', $data)) {
                $attributes['times_to_take'] = $this->normalizeTimes($data['times_to_take']);
            }
            if (array_key_exists('week_days', $data)) {
                $attributes['week_days'] = $this->normalizeWeekDays($data['week_days']);
            }
            if (array_key_exists('start_date', $data) && $data['start_date'] !== null) {
                $attributes['start_date'] = $data['start_date'];
            }
            if (array_key_exists('end_date', $data)) {
                $attributes['end_date'] = $data['end_date'];
            }
            if (array_key_exists('is_active', $data)) {
                $attributes['is_active'] = (bool) $data['is_active'];
            }

            if ($attributes !== []) {
                $schedule->update($attributes);
            }

            if (array_key_exists('medication_ids', $data)) {
                $this->syncMedications($nucleus, $schedule, $data['medication_ids'], $data['dose_quantities'] ?? []);
            }

            return $schedule->fresh(['medications']);
        });

        if ($updated->is_active) {
            $this->pruneObsoletePendingDoses($updated, now());
            $this->materializeForDate($nucleus, now());
        } else {
            $this->pruneAllPendingFutureDoses($updated, now());
        }

        $this->invalidateCache($nucleus->id);

        return $updated;
    }

    public function delete(Schedule $schedule): void
    {
        $nucleusId = $schedule->nucleus_id;
        $scheduleId = $schedule->id;
        $schedule->delete();

        $this->invalidateCache($nucleusId);

        Log::info('schedule.deleted', [
            'nucleus_id' => $nucleusId,
            'schedule_id' => $scheduleId,
        ]);
    }

    /**
     * @return Collection<int, DoseLog>
     */
    public function materializeForDate(Nucleus $nucleus, CarbonInterface $date): Collection
    {
        $dateString = $date->toDateString();

        $schedules = Schedule::query()
            ->with('medications')
            ->where('nucleus_id', $nucleus->id)
            ->where('is_active', true)
            ->whereDate('start_date', '<=', $dateString)
            ->where(function ($query) use ($dateString): void {
                $query->whereNull('end_date')
                    ->orWhereDate('end_date', '>=', $dateString);
            })
            ->get();

        $createdAny = false;

        foreach ($schedules as $schedule) {
            if (! $schedule->appliesOnDate($date)) {
                continue;
            }

            foreach ($schedule->medications as $medication) {
                // System-side opening: once an associated active regime has started, open the most recent sealed package if none is open.
                $this->packageService->ensureOpenPackage($medication, $date);

                foreach ($schedule->times_to_take ?? [] as $time) {
                    $scheduledFor = $date->copy()->setTimeFromTimeString((string) $time)->setSecond(0);

                    $doseLog = DoseLog::createOrFirst(
                        [
                            'schedule_id' => $schedule->id,
                            'medication_id' => $medication->id,
                            'scheduled_for' => $scheduledFor,
                        ],
                        [
                            'nucleus_id' => $nucleus->id,
                            'status' => DoseStatus::Pending,
                        ],
                    );

                    if ($doseLog->wasRecentlyCreated) {
                        $createdAny = true;
                    }
                }
            }
        }

        if ($createdAny) {
            DashboardService::forgetForNucleus($nucleus->id);
        }

        return DoseLog::query()
            ->with(['medication', 'schedule', 'confirmedBy'])
            ->where('nucleus_id', $nucleus->id)
            ->whereBetween('scheduled_for', [$date->copy()->startOfDay(), $date->copy()->endOfDay()])
            ->orderBy('scheduled_for')
            ->orderBy('id')
            ->get();
    }

    /**
     * @param  array<int, int|string>  $medicationIds
     * @param  array<int|string, float|int|string>  $doseQuantities
     */
    private function syncMedications(Nucleus $nucleus, Schedule $schedule, array $medicationIds, array $doseQuantities): void
    {
        $ids = array_values(array_unique(array_map('intval', $medicationIds)));

        $medications = Medication::query()
            ->where('nucleus_id', $nucleus->id)
            ->whereIn('id', $ids)
            ->get()
            ->keyBy('id');

        if ($medications->count() !== count($ids)) {
            throw new NucleusPermissionException('Um ou mais medicamentos não pertencem a este núcleo.');
        }

        $pivotPayload = [];
        foreach ($ids as $medicationId) {
            $medication = $medications->get($medicationId);
            $dose = isset($doseQuantities[$medicationId]) && is_numeric($doseQuantities[$medicationId])
                ? (float) $doseQuantities[$medicationId]
                : (float) $medication->dosage_quantity;

            $pivotPayload[$medicationId] = ['dose_quantity' => $dose];
        }

        $schedule->medications()->sync($pivotPayload);
    }

    /**
     * @param  array<int, int|string>  $weekDays
     * @return list<int>
     */
    private function normalizeWeekDays(array $weekDays): array
    {
        $days = array_values(array_unique(array_map('intval', $weekDays)));
        sort($days);

        return $days;
    }

    /**
     * @param  array<int, string>  $times
     * @return list<string>
     */
    private function normalizeTimes(array $times): array
    {
        $normalized = array_values(array_unique(array_map(
            static fn (string $time): string => trim($time),
            $times
        )));
        sort($normalized);

        return $normalized;
    }

    private function pruneAllPendingFutureDoses(Schedule $schedule, CarbonInterface $date): void
    {
        DoseLog::query()
            ->where('schedule_id', $schedule->id)
            ->where('status', DoseStatus::Pending)
            ->where('scheduled_for', '>=', $date->copy()->startOfDay())
            ->delete();
    }

    private function pruneObsoletePendingDoses(Schedule $schedule, CarbonInterface $date): void
    {
        $appliesToday = $schedule->appliesOnDate($date);
        $validMedIds = $schedule->medications->pluck('id')->all();
        $validTimestamps = [];

        if ($appliesToday) {
            foreach ($schedule->times_to_take ?? [] as $time) {
                $validTimestamps[] = $date->copy()->setTimeFromTimeString((string) $time)->setSecond(0)->format('Y-m-d H:i:s');
            }
        }

        $pendingLogs = DoseLog::query()
            ->where('schedule_id', $schedule->id)
            ->where('status', DoseStatus::Pending)
            ->whereBetween('scheduled_for', [$date->copy()->startOfDay(), $date->copy()->endOfDay()])
            ->get();

        foreach ($pendingLogs as $log) {
            $stillValid = $appliesToday
                && in_array($log->medication_id, $validMedIds, true)
                && in_array($log->scheduled_for->format('Y-m-d H:i:s'), $validTimestamps, true);

            if (! $stillValid) {
                $log->delete();
            }
        }
    }

    private function invalidateCache(int $nucleusId): void
    {
        DashboardService::forgetForNucleus($nucleusId);
        Cache::forget("schedules:nucleus:{$nucleusId}");
    }
}
