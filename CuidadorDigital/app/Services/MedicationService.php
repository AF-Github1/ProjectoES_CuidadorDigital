<?php

namespace App\Services;

use App\Enums\MedicationPackageStatus;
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
        private readonly MedicationPackageService $packageService,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(Nucleus $nucleus, array $data): Medication
    {
        $medication = DB::transaction(function () use ($nucleus, $data): Medication {
            $packageCount = max(1, min(50, (int) ($data['package_count'] ?? 1)));
            $quantityPerPackage = isset($data['quantity_per_package']) && is_numeric($data['quantity_per_package'])
                ? (float) $data['quantity_per_package']
                : null;

            $totalQuantity = $quantityPerPackage !== null
                ? round($quantityPerPackage * $packageCount, 2)
                : (float) $data['total_quantity'];

            $initialPerPackage = $quantityPerPackage ?? round($totalQuantity / $packageCount, 2);

            $medication = new Medication([
                'nucleus_id' => $nucleus->id,
                'name' => trim((string) $data['name']),
                'dosage_quantity' => (float) $data['dosage_quantity'],
                'unit_type' => trim((string) $data['unit_type']),
                'total_quantity' => $totalQuantity,
                'min_quantity' => (float) $data['min_quantity'],
                'expiry_date' => $data['expiry_date'] ?? null,
                'added_date' => now()->toDateString(),
                // Newly added medications are never marked opened until an associated regime starts.
                'opened_at' => null,
                'description' => $data['description'] ?? null,
            ]);

            $medication->status = $medication->computeStatus();
            $medication->save();

            // Create the actual physical package instances (sealed, unopened).
            $this->packageService->addPackages($medication, [
                'package_type' => $data['package_type'] ?? $medication->defaultPackageType(),
                'package_count' => $packageCount,
                'initial_quantity' => $initialPerPackage,
                'expiry_date' => $data['expiry_date'] ?? null,
                'label' => $data['package_label'] ?? null,
            ]);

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

            return $medication->fresh(['packages']);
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

        // Keep existing package instances consistent when parent aggregate fields are edited directly.
        if (
            (array_key_exists('total_quantity', $data) || array_key_exists('expiry_date', $data) || array_key_exists('opened_at', $data))
            && $medication->packages()->exists()
        ) {
            $primaryPackage = $medication->packages()
                ->whereIn('status', [MedicationPackageStatus::Open->value, MedicationPackageStatus::Sealed->value])
                ->orderByRaw("CASE WHEN status = 'open' THEN 0 ELSE 1 END")
                ->orderByDesc('id')
                ->first()
                ?? $medication->packages()->orderByDesc('id')->first();

            if ($primaryPackage !== null) {
                $otherUsableSum = (float) $medication->packages()
                    ->where('id', '!=', $primaryPackage->id)
                    ->whereIn('status', [MedicationPackageStatus::Open->value, MedicationPackageStatus::Sealed->value])
                    ->sum('remaining_quantity');

                if (array_key_exists('total_quantity', $data)) {
                    $newPrimaryRemaining = round(max(0.0, (float) $medication->total_quantity - $otherUsableSum), 2);
                    $primaryPackage->remaining_quantity = $newPrimaryRemaining;
                    if ($newPrimaryRemaining <= 0.0) {
                        $primaryPackage->status = MedicationPackageStatus::Empty;
                    } elseif ($primaryPackage->status === MedicationPackageStatus::Empty) {
                        $primaryPackage->status = $primaryPackage->opened_at !== null
                            ? MedicationPackageStatus::Open
                            : MedicationPackageStatus::Sealed;
                    }
                }

                if (array_key_exists('expiry_date', $data)) {
                    $primaryPackage->expiry_date = $medication->expiry_date;
                    if ($primaryPackage->isPrintedExpired()) {
                        $primaryPackage->status = MedicationPackageStatus::Expired;
                    }
                }

                if (array_key_exists('opened_at', $data)) {
                    $primaryPackage->opened_at = $medication->opened_at;
                    if ($medication->opened_at !== null && $primaryPackage->status === MedicationPackageStatus::Sealed) {
                        $primaryPackage->status = MedicationPackageStatus::Open;
                    }
                }

                $primaryPackage->save();
            }
        }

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
