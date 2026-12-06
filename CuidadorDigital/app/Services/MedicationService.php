<?php

namespace App\Services;

use App\Enums\MedicationStatus;
use App\Events\LowStockDetectedEvent;
use App\Events\OutOfStockDetectedEvent;
use App\Models\Medication;
use App\Models\Nucleus;
use App\Models\Schedule;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class MedicationService
{
    public function __construct(
        private readonly ScheduleService $scheduleService,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(Nucleus $nucleus, array $data): Medication
    {
        $medication = DB::transaction(function () use ($nucleus, $data): Medication {
            $medication = new Medication([
                'nucleus_id' => $nucleus->id,
                'name' => trim((string) $data['name']),
                'dosage_quantity' => (float) $data['dosage_quantity'],
                'unit_type' => trim((string) $data['unit_type']),
                'total_quantity' => (float) $data['total_quantity'],
                'min_quantity' => (float) $data['min_quantity'],
                'expiry_date' => $data['expiry_date'] ?? null,
                'added_date' => now()->toDateString(),
                'opened_at' => $data['opened_at'] ?? null,
                'description' => $data['description'] ?? null,
            ]);

            $medication->status = $medication->computeStatus();
            $medication->save();

            $times = $data['times_to_take'] ?? [];
            $weekDays = $data['week_days'] ?? [];

            if (is_array($times) && $times !== [] && is_array($weekDays) && $weekDays !== []) {
                $this->scheduleService->create($nucleus, [
                    'label' => $medication->name,
                    'medication_ids' => [$medication->id],
                    'times_to_take' => $times,
                    'week_days' => $weekDays,
                    'start_date' => $data['start_date'] ?? now()->toDateString(),
                    'end_date' => $data['end_date'] ?? null,
                    'is_active' => true,
                ]);
            }

            return $medication;
        });

        $this->invalidateCache($nucleus->id);

        Log::info('medication.created', [
            'nucleus_id' => $nucleus->id,
            'medication_id' => $medication->id,
            'status' => $medication->status->value,
        ]);

        return $medication;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Medication $medication, array $data): Medication
    {
        $previousStatus = $medication->status;

        $fillableFields = [
            'name',
            'dosage_quantity',
            'unit_type',
            'total_quantity',
            'min_quantity',
            'expiry_date',
            'opened_at',
            'description',
        ];

        foreach ($fillableFields as $field) {
            if (array_key_exists($field, $data)) {
                $medication->{$field} = $data[$field];
            }
        }

        $medication->status = $medication->computeStatus();
        $medication->save();

        if ($medication->status === MedicationStatus::OutOfStock && $previousStatus !== MedicationStatus::OutOfStock) {
            OutOfStockDetectedEvent::dispatch($medication);
        } elseif ($medication->status === MedicationStatus::LowStock && $previousStatus !== MedicationStatus::LowStock) {
            LowStockDetectedEvent::dispatch($medication);
        }

        $this->invalidateCache($medication->nucleus_id);

        Log::info('medication.updated', [
            'nucleus_id' => $medication->nucleus_id,
            'medication_id' => $medication->id,
            'status' => $medication->status->value,
        ]);

        return $medication;
    }

    public function adjustStock(
        Medication $medication,
        float $newTotalQuantity,
        ?string $expiryDate = null,
        ?string $openedAt = null,
    ): Medication {
        $payload = ['total_quantity' => $newTotalQuantity];

        if ($expiryDate !== null) {
            $payload['expiry_date'] = $expiryDate;
        }

        if ($openedAt !== null) {
            $payload['opened_at'] = $openedAt;
        }

        return $this->update($medication, $payload);
    }

    public function delete(Medication $medication): void
    {
        $nucleusId = $medication->nucleus_id;
        $medicationId = $medication->id;

        DB::transaction(function () use ($medication): void {
            $scheduleIds = $medication->schedules()->pluck('schedules.id')->all();
            $medication->delete();

            if ($scheduleIds !== []) {
                Schedule::query()
                    ->whereIn('id', $scheduleIds)
                    ->whereDoesntHave('medications')
                    ->delete();
            }
        });

        $this->invalidateCache($nucleusId);

        Log::info('medication.deleted', [
            'nucleus_id' => $nucleusId,
            'medication_id' => $medicationId,
        ]);
    }

    private function invalidateCache(int $nucleusId): void
    {
        DashboardService::forgetForNucleus($nucleusId);
        Cache::forget("schedules:nucleus:{$nucleusId}");
    }
}
