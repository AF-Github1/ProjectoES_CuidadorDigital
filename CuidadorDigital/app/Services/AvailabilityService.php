<?php

namespace App\Services;

use App\Enums\RentalStatus;
use App\Models\Equipment;
use App\Models\RentalRecord;
use App\Models\StatusRecord;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AvailabilityService
{
    public function isAvailable(
        Equipment $equipment,
        CarbonInterface $from,
        CarbonInterface $until,
        ?int $ignoreRecordId = null
    ): bool {
        $hasBlockingRental = RentalRecord::query()
            ->blockingBetween($from, $until)
            ->when($ignoreRecordId !== null, fn ($q) => $q->where('rental_record.id_record', '!=', $ignoreRecordId))
            ->whereHas('equipment', fn ($q) => $q->where('equipment.pin', $equipment->pin))
            ->exists();

        if ($hasBlockingRental) {
            return false;
        }

        $hasStatusBlock = StatusRecord::query()
            ->where('pin', $equipment->pin)
            ->activeBetween($from->copy()->startOfDay(), $until->copy()->endOfDay())
            ->exists();

        return ! $hasStatusBlock;
    }

    public function unavailablePins(
        CarbonInterface $from,
        CarbonInterface $until,
        ?int $ignoreRecordId = null
    ): Collection {
        $fromDate = $from->copy()->startOfDay()->toDateString();
        $toDate = $until->copy()->startOfDay()->toDateString();
        $todayDate = today()->toDateString();

        $rentalPins = DB::table('equipment_order')
            ->join('rental_record', 'equipment_order.id_record', '=', 'rental_record.id_record')
            ->whereIn('rental_record.order_status', RentalStatus::blockingValues())
            ->whereDate('rental_record.rental_date', '<=', $toDate)
            ->where(function ($q) use ($fromDate, $toDate, $todayDate): void {
                $q->whereDate('rental_record.max_return_date', '>=', $fromDate);

                if ($toDate >= $todayDate) {
                    $q->orWhere(function ($overdue) use ($todayDate): void {
                        $overdue->where('rental_record.order_status', RentalStatus::Active->value)
                            ->whereDate('rental_record.max_return_date', '<', $todayDate);
                    });
                }
            })
            ->when($ignoreRecordId !== null, fn ($q) => $q->where('rental_record.id_record', '!=', $ignoreRecordId))
            ->distinct()
            ->pluck('equipment_order.pin');

        $statusPins = StatusRecord::query()
            ->activeBetween($from->copy()->startOfDay(), $until->copy()->endOfDay())
            ->distinct()
            ->pluck('pin');

        return $rentalPins
            ->merge($statusPins)
            ->map(fn ($pin): int => (int) $pin)
            ->unique()
            ->values();
    }

    public function currentStatus(Equipment $equipment): string
    {
        $today = now()->startOfDay();

        $inMaintenance = StatusRecord::query()
            ->where('pin', $equipment->pin)
            ->activeBetween($today, $today->copy()->endOfDay())
            ->exists();

        if ($inMaintenance) {
            return 'maintenance';
        }

        $isRented = RentalRecord::query()
            ->blockingBetween($today, $today)
            ->whereHas('equipment', fn ($q) => $q->where('equipment.pin', $equipment->pin))
            ->exists();

        if ($isRented) {
            return 'rented';
        }

        return 'available';
    }

    public function currentStatusLabel(Equipment $equipment): string
    {
        return self::statusLabel($this->currentStatus($equipment));
    }

    public static function statusLabel(string $status): string
    {
        return match ($status) {
            'available' => 'Disponível',
            'rented' => 'Alugado',
            'maintenance' => 'Em manutenção',
            default => $status,
        };
    }

    /**
     * Return upcoming blocking rentals and status records from today onward.
     * Never exposes client identifiers or personal data.
     */
    public function upcomingUnavailablePeriods(Equipment $equipment): Collection
    {
        $today = now()->startOfDay();

        $rentalPeriods = RentalRecord::query()
            ->blocking()
            ->whereDate('max_return_date', '>=', $today->toDateString())
            ->whereHas('equipment', fn ($q) => $q->where('equipment.pin', $equipment->pin))
            ->orderBy('rental_date')
            ->get(['id_record', 'rental_date', 'max_return_date'])
            ->map(fn (RentalRecord $rental): array => [
                'type' => 'rental',
                'label' => 'Reservado / Alugado',
                'start' => $rental->rental_date,
                'end' => $rental->max_return_date,
            ]);

        $statusPeriods = StatusRecord::query()
            ->where('pin', $equipment->pin)
            ->where(function ($q) use ($today): void {
                $q->whereNull('end_date')
                    ->orWhere('end_date', '>=', $today->toDateTimeString());
            })
            ->orderBy('start_date')
            ->get(['id_status_record', 'start_date', 'end_date'])
            ->map(fn (StatusRecord $record): array => [
                'type' => 'maintenance',
                'label' => 'Manutenção / Indisponível',
                'start' => $record->start_date,
                'end' => $record->end_date,
            ]);

        return $rentalPeriods
            ->concat($statusPeriods)
            ->sortBy(fn (array $period): int => $period['start']->getTimestamp())
            ->values();
    }

    /**
     * Find the earliest start date of any blocking rental or status record overlapping [$from, $until].
     */
    public function firstConflictDate(
        iterable $equipment,
        CarbonInterface $from,
        CarbonInterface $until,
        ?int $ignoreRecordId = null,
    ): ?CarbonInterface {
        $pins = [];
        foreach ($equipment as $unit) {
            $pins[] = (int) $unit->pin;
        }

        if ($pins === []) {
            return null;
        }

        $earliestRental = RentalRecord::query()
            ->blocking()
            ->overlapping($from, $until)
            ->when($ignoreRecordId !== null, fn ($q) => $q->where('rental_record.id_record', '!=', $ignoreRecordId))
            ->whereHas('equipment', fn ($q) => $q->whereIn('equipment.pin', $pins))
            ->orderBy('rental_date')
            ->first(['rental_date']);

        $earliestStatus = StatusRecord::query()
            ->whereIn('pin', $pins)
            ->activeBetween($from->copy()->startOfDay(), $until->copy()->endOfDay())
            ->orderBy('start_date')
            ->first(['start_date']);

        $candidates = array_filter([
            $earliestRental?->rental_date,
            $earliestStatus?->start_date,
        ]);

        if ($candidates === []) {
            return null;
        }

        usort($candidates, fn (CarbonInterface $a, CarbonInterface $b): int => $a->getTimestamp() <=> $b->getTimestamp());

        return $candidates[0];
    }
}
