<?php

namespace App\Services;

use App\Enums\MedicationPackageStatus;
use App\Enums\MedicationStatus;
use App\Events\LowStockDetectedEvent;
use App\Events\OutOfStockDetectedEvent;
use App\Models\Medication;
use App\Models\MedicationPackage;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class MedicationPackageService
{
    /**
     * Add one or more sealed physical instances (boxes, bottles, tubes, etc.) to a medication.
     * Instances are never marked as opened on creation unless explicitly forced later.
     *
     * @param  array<string, mixed>  $data
     * @return Collection<int, MedicationPackage>
     */
    public function addPackages(Medication $medication, array $data): Collection
    {
        return DB::transaction(function () use ($medication, $data): Collection {
            $count = max(1, min(50, (int) ($data['package_count'] ?? 1)));
            $quantityPerPackage = round(max(0.0, (float) ($data['initial_quantity'] ?? $data['quantity_per_package'] ?? 0)), 2);
            $packageType = trim((string) ($data['package_type'] ?? $medication->defaultPackageType()));
            if ($packageType === '') {
                $packageType = $medication->defaultPackageType();
            }

            $expiryDate = $data['expiry_date'] ?? null;
            $baseLabel = isset($data['label']) && is_string($data['label']) && trim($data['label']) !== ''
                ? trim($data['label'])
                : null;
            $notes = isset($data['notes']) && is_string($data['notes']) && trim($data['notes']) !== ''
                ? trim($data['notes'])
                : null;

            $existingCount = $medication->packages()->count();
            $created = collect();

            for ($i = 1; $i <= $count; $i++) {
                $seq = $existingCount + $i;
                $label = $baseLabel !== null
                    ? ($count > 1 ? "{$baseLabel} #{$i}" : $baseLabel)
                    : ucfirst($packageType)." #{$seq}";

                $status = MedicationPackageStatus::Sealed;
                if ($expiryDate !== null && now()->startOfDay()->gt($expiryDate)) {
                    $status = MedicationPackageStatus::Expired;
                } elseif ($quantityPerPackage <= 0) {
                    $status = MedicationPackageStatus::Empty;
                }

                $pkg = MedicationPackage::create([
                    'medication_id' => $medication->id,
                    'label' => $label,
                    'package_type' => $packageType,
                    'initial_quantity' => $quantityPerPackage,
                    'remaining_quantity' => $quantityPerPackage,
                    'status' => $status,
                    'expiry_date' => $expiryDate,
                    'opened_at' => null,
                    'notes' => $notes,
                ]);

                $created->push($pkg);
            }

            $this->syncMedicationFromPackages($medication);

            Log::info('medication.packages_added', [
                'nucleus_id' => $medication->nucleus_id,
                'medication_id' => $medication->id,
                'count' => $created->count(),
                'package_type' => $packageType,
            ]);

            return $created;
        });
    }

    /**
     * Ensure the medication has an actively opened package when its regime starts or consumption happens.
     * Picks the most recently added eligible sealed package if none is currently open.
     */
    public function ensureOpenPackage(Medication $medication, ?CarbonInterface $openedAt = null): ?MedicationPackage
    {
        $today = ($openedAt ?? now())->copy()->startOfDay();

        $currentOpen = $medication->packages()
            ->where('status', MedicationPackageStatus::Open->value)
            ->where('remaining_quantity', '>', 0)
            ->orderByDesc('id')
            ->first();

        if ($currentOpen !== null && ! $currentOpen->isPrintedExpired()) {
            return $currentOpen;
        }

        // Select the most recent sealed non-expired package with remaining stock.
        $nextSealed = $medication->packages()
            ->where('status', MedicationPackageStatus::Sealed->value)
            ->where('remaining_quantity', '>', 0)
            ->where(function ($query) use ($today): void {
                $query->whereNull('expiry_date')
                    ->orWhereDate('expiry_date', '>=', $today->toDateString());
            })
            ->orderByDesc('id')
            ->first();

        if ($nextSealed === null) {
            return null;
        }

        $nextSealed->forceFill([
            'status' => MedicationPackageStatus::Open,
            'opened_at' => $today->toDateString(),
        ])->save();

        $this->syncMedicationFromPackages($medication);

        Log::info('medication.package_auto_opened', [
            'nucleus_id' => $medication->nucleus_id,
            'medication_id' => $medication->id,
            'package_id' => $nextSealed->id,
        ]);

        return $nextSealed->fresh();
    }

    /**
     * Deduct a consumed dose across physical packages.
     * Automatically opens a sealed instance if needed and rotates to the next queued instance when one becomes empty.
     * Returns false when the medication has no tracked packages (legacy fallback).
     */
    public function consumeFromPackages(Medication $medication, float $dose, ?CarbonInterface $at = null): bool
    {
        $hasPackages = $medication->packages()->exists();
        if (! $hasPackages) {
            return false;
        }

        $remainingToDeduct = max(0.0, round($dose, 2));
        $effectiveDate = $at ?? now();

        while ($remainingToDeduct > 0.0) {
            $active = $medication->packages()
                ->where('status', MedicationPackageStatus::Open->value)
                ->where('remaining_quantity', '>', 0)
                ->orderByDesc('id')
                ->lockForUpdate()
                ->first();

            if ($active === null || $active->isPrintedExpired()) {
                if ($active !== null && $active->isPrintedExpired()) {
                    $active->forceFill(['status' => MedicationPackageStatus::Expired])->save();
                }
                $active = $this->ensureOpenPackage($medication, $effectiveDate);
            }

            if ($active === null) {
                break;
            }

            $available = (float) $active->remaining_quantity;

            if ($available > $remainingToDeduct) {
                $active->forceFill([
                    'remaining_quantity' => round($available - $remainingToDeduct, 2),
                ])->save();
                $remainingToDeduct = 0.0;
            } else {
                $remainingToDeduct = round($remainingToDeduct - $available, 2);
                $active->forceFill([
                    'remaining_quantity' => 0.0,
                    'status' => MedicationPackageStatus::Empty,
                ])->save();

                // Current package is now empty: automatically open the next queued instance if available.
                $this->ensureOpenPackage($medication, $effectiveDate);
            }
        }

        $this->syncMedicationFromPackages($medication, dispatchStockEvents: false);

        return true;
    }

    /**
     * Forcibly edit any attribute or state of a physical package instance.
     *
     * @param  array<string, mixed>  $data
     */
    public function forceUpdatePackage(MedicationPackage $package, array $data): MedicationPackage
    {
        $updated = DB::transaction(function () use ($package, $data): MedicationPackage {
            $medication = $package->medication;
            $previousStatus = $package->status;

            if (array_key_exists('label', $data)) {
                $package->label = is_string($data['label']) && trim($data['label']) !== ''
                    ? trim($data['label'])
                    : null;
            }
            if (array_key_exists('package_type', $data) && is_string($data['package_type']) && trim($data['package_type']) !== '') {
                $package->package_type = trim($data['package_type']);
            }
            if (array_key_exists('initial_quantity', $data) && $data['initial_quantity'] !== null) {
                $package->initial_quantity = round(max(0.0, (float) $data['initial_quantity']), 2);
            }
            if (array_key_exists('remaining_quantity', $data) && $data['remaining_quantity'] !== null) {
                $package->remaining_quantity = round(max(0.0, (float) $data['remaining_quantity']), 2);
            }
            if (array_key_exists('expiry_date', $data)) {
                $package->expiry_date = $data['expiry_date'] ?: null;
            }
            if (array_key_exists('notes', $data)) {
                $package->notes = is_string($data['notes']) && trim($data['notes']) !== ''
                    ? trim($data['notes'])
                    : null;
            }

            $forcedStatus = null;
            if (array_key_exists('status', $data) && $data['status'] !== null) {
                $forcedStatus = $data['status'] instanceof MedicationPackageStatus
                    ? $data['status']
                    : MedicationPackageStatus::from((string) $data['status']);
                $package->status = $forcedStatus;
            }

            if (array_key_exists('opened_at', $data)) {
                $package->opened_at = $data['opened_at'] ?: null;
            } elseif ($forcedStatus === MedicationPackageStatus::Open && $package->opened_at === null) {
                $package->opened_at = now()->toDateString();
            } elseif ($forcedStatus === MedicationPackageStatus::Sealed) {
                $package->opened_at = null;
            }

            if ($forcedStatus === MedicationPackageStatus::Empty && ! array_key_exists('remaining_quantity', $data)) {
                $package->remaining_quantity = 0.0;
            }

            $package->save();

            // If an open package was forced empty and wasn't already empty, promote the next queued sealed package.
            if (
                $previousStatus === MedicationPackageStatus::Open
                && $package->status === MedicationPackageStatus::Empty
            ) {
                $this->ensureOpenPackage($medication);
            }

            $this->syncMedicationFromPackages($medication);

            Log::info('medication.package_updated', [
                'nucleus_id' => $medication->nucleus_id,
                'medication_id' => $medication->id,
                'package_id' => $package->id,
                'status' => $package->status->value,
            ]);

            return $package->fresh();
        });

        return $updated;
    }

    public function deletePackage(MedicationPackage $package): void
    {
        DB::transaction(function () use ($package): void {
            $medication = $package->medication;
            $packageId = $package->id;
            $package->delete();

            $this->syncMedicationFromPackages($medication);

            Log::info('medication.package_deleted', [
                'nucleus_id' => $medication->nucleus_id,
                'medication_id' => $medication->id,
                'package_id' => $packageId,
            ]);
        });
    }

    /**
     * Recompute parent Medication aggregate fields from its physical package instances.
     */
    public function syncMedicationFromPackages(Medication $medication, bool $dispatchStockEvents = true): Medication
    {
        $packages = $medication->packages()->orderByDesc('id')->get();
        if ($packages->isEmpty()) {
            return $medication;
        }

        $previousStatus = $medication->status;

        $usablePackages = $packages->filter(
            fn (MedicationPackage $pkg): bool => $pkg->status->countsTowardsStock() && ! $pkg->isPrintedExpired()
        );

        $totalQuantity = round((float) $usablePackages->sum('remaining_quantity'), 2);

        $activeOpen = $usablePackages->first(
            fn (MedicationPackage $pkg): bool => $pkg->status === MedicationPackageStatus::Open
        );

        $openedAt = $activeOpen?->opened_at;

        $expiryDate = null;
        if ($activeOpen !== null && $activeOpen->expiry_date !== null) {
            $expiryDate = $activeOpen->expiry_date;
        } else {
            $earliestUsableExpiry = $usablePackages
                ->filter(fn (MedicationPackage $pkg): bool => $pkg->expiry_date !== null)
                ->sortBy('expiry_date')
                ->first();

            if ($earliestUsableExpiry !== null) {
                $expiryDate = $earliestUsableExpiry->expiry_date;
            } else {
                $expiredPkg = $packages
                    ->filter(fn (MedicationPackage $pkg): bool => $pkg->expiry_date !== null && $pkg->status === MedicationPackageStatus::Expired)
                    ->sortBy('expiry_date')
                    ->first();
                $expiryDate = $expiredPkg?->expiry_date;
            }
        }

        $medication->total_quantity = $totalQuantity;
        $medication->opened_at = $openedAt;
        $medication->expiry_date = $expiryDate;
        $medication->status = $medication->computeStatus();
        $medication->save();

        if ($dispatchStockEvents) {
            if ($medication->status === MedicationStatus::OutOfStock && $previousStatus !== MedicationStatus::OutOfStock) {
                OutOfStockDetectedEvent::dispatch($medication);
            } elseif ($medication->status === MedicationStatus::LowStock && $previousStatus !== MedicationStatus::LowStock) {
                LowStockDetectedEvent::dispatch($medication);
            }
        }

        DashboardService::forgetForNucleus($medication->nucleus_id);
        Cache::forget("schedules:nucleus:{$medication->nucleus_id}");

        return $medication;
    }
}
