<?php

namespace Tests\Unit\Pricing;

use App\Enums\RentalStatus;
use App\Models\Equipment;
use App\Models\Location;
use App\Models\RentalRecord;
use App\Models\Specification;
use App\Services\PricingCalculator;
use App\Support\Geo;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Tests\TestCase;

class PricingCalculatorTest extends TestCase
{
    private PricingCalculator $calculator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->calculator = new PricingCalculator;
    }

    private function makeUnit(int $pin, float $dailyPrice, float $lat = 37.7412, float $lng = -25.6756): Equipment
    {
        $spec = new Specification([
            'cat_code' => $pin % 10000,
            'name' => 'EX-200',
            'brand' => 'Komatsu',
            'time_price' => $dailyPrice,
        ]);

        $warehouse = new Location([
            'name' => 'Armazém Ponta Delgada',
            'type' => 'warehouse',
            'latitude' => $lat,
            'longitude' => $lng,
        ]);

        $unit = new Equipment(['pin' => $pin]);
        $unit->setRelation('specification', $spec);
        $unit->setRelation('location', $warehouse);

        return $unit;
    }

    public function test_one_day_rental_has_no_discount_and_zero_delivery_when_destination_is_null(): void
    {
        $unit = $this->makeUnit(10000001, 200.00);
        $from = Carbon::parse('2026-06-10');
        $until = Carbon::parse('2026-06-10');

        $quote = $this->calculator->quote([$unit], $from, $until, null);

        $this->assertSame(1, $quote->days);
        $this->assertSame(200.00, $quote->subtotal);
        $this->assertSame(0.00, $quote->discount);
        $this->assertSame(0.00, $quote->delivery);
        $this->assertSame(200.00, $quote->total);
    }

    public function test_seven_day_rental_gets_ten_percent_discount(): void
    {
        $unit = $this->makeUnit(10000002, 100.00);
        $from = Carbon::parse('2026-06-01');
        $until = Carbon::parse('2026-06-07'); // 7 inclusive days

        $quote = $this->calculator->quote([$unit], $from, $until, null);

        $this->assertSame(7, $quote->days);
        $this->assertSame(700.00, $quote->subtotal);
        $this->assertSame(70.00, $quote->discount);
        $this->assertSame(630.00, $quote->total);
    }

    public function test_twenty_eight_or_more_days_gets_twenty_five_percent_discount(): void
    {
        $unit = $this->makeUnit(10000003, 100.00);
        $from = Carbon::parse('2026-06-01');
        $until = Carbon::parse('2026-06-28'); // 28 inclusive days

        $quote = $this->calculator->quote([$unit], $from, $until, null);

        $this->assertSame(28, $quote->days);
        $this->assertSame(2800.00, $quote->subtotal);
        $this->assertSame(700.00, $quote->discount);
        $this->assertSame(2100.00, $quote->total);
    }

    public function test_multiple_units_sum_correctly(): void
    {
        $unitA = $this->makeUnit(10000004, 100.00);
        $unitB = $this->makeUnit(10000005, 150.00);
        $from = Carbon::parse('2026-06-01');
        $until = Carbon::parse('2026-06-03'); // 3 days

        $quote = $this->calculator->quote([$unitA, $unitB], $from, $until, null);

        $this->assertSame(3, $quote->days);
        $this->assertCount(2, $quote->lines);
        $this->assertSame(750.00, $quote->subtotal);
        $this->assertSame(0.00, $quote->discount);
        $this->assertSame(750.00, $quote->total);
    }

    public function test_delivery_fee_uses_minimum_for_near_destination_and_distance_for_far_destination(): void
    {
        $unit = $this->makeUnit(10000006, 100.00, 37.7412, -25.6756); // Ponta Delgada
        $from = Carbon::parse('2026-06-01');
        $until = Carbon::parse('2026-06-02'); // 2 days

        $nearDestination = new Location([
            'latitude' => 37.7450,
            'longitude' => -25.6700,
        ]);
        $nearQuote = $this->calculator->quote([$unit], $from, $until, $nearDestination);
        $this->assertSame(25.00, $nearQuote->delivery);
        $this->assertSame(225.00, $nearQuote->total);

        $farDestination = new Location([
            'latitude' => 38.6550,
            'longitude' => -27.2167, // Angra do Heroísmo (~169 km)
        ]);
        $expectedDelivery = round(Geo::haversineKm(37.7412, -25.6756, 38.6550, -27.2167) * 2 * 1.50, 2);
        $farQuote = $this->calculator->quote([$unit], $from, $until, $farDestination);
        $this->assertGreaterThan(25.00, $farQuote->delivery);
        $this->assertSame($expectedDelivery, $farQuote->delivery);
        $this->assertSame(round(200.00 + $expectedDelivery, 2), $farQuote->total);
    }

    public function test_extension_quote_covers_only_extra_days_and_uses_new_total_tier(): void
    {
        $unit = $this->makeUnit(10000007, 100.00);

        $rental = new RentalRecord([
            'order_status' => RentalStatus::Active,
            'rental_date' => '2026-06-01',
            'max_return_date' => '2026-06-05', // 5 days originally (0% tier)
            'price' => 500.00,
        ]);
        $rental->setRelation('equipment', new EloquentCollection([$unit]));

        // Extend by 3 days → new total = 8 days (10% tier), extra days = 3 → 3 * 100 * 0.90 = 270.00
        $quote = $this->calculator->extensionQuote($rental, Carbon::parse('2026-06-08'));

        $this->assertSame(3, $quote->days);
        $this->assertSame(300.00, $quote->subtotal);
        $this->assertSame(30.00, $quote->discount);
        $this->assertSame(0.00, $quote->delivery);
        $this->assertSame(270.00, $quote->total);
    }

    public function test_azores_spring_forward_dst_sunday_counts_exact_calendar_days(): void
    {
        $unit = $this->makeUnit(10000008, 100.00);

        // 2026-03-29 is Atlantic/Azores DST spring-forward (23-hour day)
        $from = Carbon::parse('2026-03-29', 'Atlantic/Azores');
        $until = Carbon::parse('2026-03-30', 'Atlantic/Azores');

        $quote = $this->calculator->quote([$unit], $from, $until, null);
        $this->assertSame(2, $quote->days);
        $this->assertSame(200.00, $quote->total);

        $rental = new RentalRecord([
            'order_status' => RentalStatus::Active,
            'rental_date' => '2026-03-28',
            'max_return_date' => '2026-03-29',
            'price' => 200.00,
        ]);
        $rental->setRelation('equipment', new EloquentCollection([$unit]));

        $extQuote = $this->calculator->extensionQuote($rental, Carbon::parse('2026-03-30', 'Atlantic/Azores'));
        $this->assertSame(1, $extQuote->days);
        $this->assertSame(100.00, $extQuote->total);
    }
}
