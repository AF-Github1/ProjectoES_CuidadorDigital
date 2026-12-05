<?php

namespace App\Services;

use App\Models\Equipment;
use App\Models\Location;
use App\Models\RentalRecord;
use App\Support\Geo;
use App\Support\PriceQuote;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use InvalidArgumentException;

class PricingCalculator
{
    public function quote(
        iterable $equipment,
        CarbonInterface $from,
        CarbonInterface $until,
        ?Location $destination = null
    ): PriceQuote {
        $fromUtc = Carbon::createFromFormat('!Y-m-d', $from->toDateString(), 'UTC');
        $untilUtc = Carbon::createFromFormat('!Y-m-d', $until->toDateString(), 'UTC');
        $days = max(1, (int) $fromUtc->diffInDays($untilUtc) + 1);

        $discountRate = $this->discountRateForDays($days);
        $feePerKm = (float) config('rentals.delivery_fee_per_km', 1.50);
        $minFee = (float) config('rentals.delivery_min_fee', 25.00);

        $lines = [];
        $subtotal = 0.0;
        $discount = 0.0;
        $delivery = 0.0;

        foreach ($equipment as $unit) {
            $daily = round((float) ($unit->specification?->time_price ?? 0.0), 2);
            $lineSubtotal = round($days * $daily, 2);
            $lineDiscount = round($lineSubtotal * $discountRate, 2);

            $lineDelivery = 0.0;
            if ($destination !== null && $unit->location !== null) {
                $km = Geo::haversineKm(
                    (float) $unit->location->latitude,
                    (float) $unit->location->longitude,
                    (float) $destination->latitude,
                    (float) $destination->longitude
                );
                $lineDelivery = round(max($minFee, $km * 2 * $feePerKm), 2);
            }

            $lineTotal = round($lineSubtotal - $lineDiscount + $lineDelivery, 2);

            $lines[$unit->pin] = [
                'pin' => (int) $unit->pin,
                'name' => $unit->name,
                'daily' => $daily,
                'subtotal' => $lineSubtotal,
                'discount' => $lineDiscount,
                'delivery' => $lineDelivery,
                'total' => $lineTotal,
            ];

            $subtotal += $lineSubtotal;
            $discount += $lineDiscount;
            $delivery += $lineDelivery;
        }

        $subtotal = round($subtotal, 2);
        $discount = round($discount, 2);
        $delivery = round($delivery, 2);
        $total = round($subtotal - $discount + $delivery, 2);

        return new PriceQuote(
            days: $days,
            lines: $lines,
            subtotal: $subtotal,
            discount: $discount,
            delivery: $delivery,
            total: $total,
        );
    }

    public function extensionQuote(RentalRecord $rental, CarbonInterface $newUntil): PriceQuote
    {
        $currentMaxUtc = Carbon::createFromFormat('!Y-m-d', $rental->max_return_date->toDateString(), 'UTC');
        $newUntilUtc = Carbon::createFromFormat('!Y-m-d', $newUntil->toDateString(), 'UTC');
        $extraDays = (int) $currentMaxUtc->diffInDays($newUntilUtc, false);

        if ($extraDays <= 0) {
            throw new InvalidArgumentException('A nova data de devolução deve ser posterior à data limite atual.');
        }

        $rental->loadMissing('equipment.specification');

        $newTotalDays = $rental->days() + $extraDays;
        $discountRate = $this->discountRateForDays($newTotalDays);

        $lines = [];
        $subtotal = 0.0;
        $discount = 0.0;

        foreach ($rental->equipment as $unit) {
            $daily = round((float) ($unit->specification?->time_price ?? 0.0), 2);
            $lineSubtotal = round($extraDays * $daily, 2);
            $lineDiscount = round($lineSubtotal * $discountRate, 2);
            $lineTotal = round($lineSubtotal - $lineDiscount, 2);

            $lines[$unit->pin] = [
                'pin' => (int) $unit->pin,
                'name' => $unit->name,
                'daily' => $daily,
                'subtotal' => $lineSubtotal,
                'discount' => $lineDiscount,
                'delivery' => 0.0,
                'total' => $lineTotal,
            ];

            $subtotal += $lineSubtotal;
            $discount += $lineDiscount;
        }

        $subtotal = round($subtotal, 2);
        $discount = round($discount, 2);
        $total = round($subtotal - $discount, 2);

        return new PriceQuote(
            days: $extraDays,
            lines: $lines,
            subtotal: $subtotal,
            discount: $discount,
            delivery: 0.0,
            total: $total,
        );
    }

    public function discountRateForDays(int $days): float
    {
        $tiers = config('rentals.discounts', []);
        usort($tiers, fn (array $a, array $b): int => $b['min_days'] <=> $a['min_days']);

        foreach ($tiers as $tier) {
            if ($days >= $tier['min_days']) {
                return (float) $tier['rate'];
            }
        }

        return 0.0;
    }

    public function weeklyPrice(float $dailyRate): float
    {
        return round($dailyRate * 7 * (1 - $this->discountRateForDays(7)), 2);
    }

    public function monthlyPrice(float $dailyRate): float
    {
        return round($dailyRate * 28 * (1 - $this->discountRateForDays(28)), 2);
    }
}
