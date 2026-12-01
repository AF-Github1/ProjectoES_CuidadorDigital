<?php

namespace Tests\Feature\Services;

use App\Enums\RentalStatus;
use App\Models\Client;
use App\Models\Equipment;
use App\Models\Order;
use App\Models\RentalRecord;
use App\Services\DashboardStats;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardStatsTest extends TestCase
{
    use RefreshDatabase;

    public function test_usage_by_month_splits_across_months_multiplies_units_uses_return_date_and_excludes_unpaid(): void
    {
        $this->travelTo(now()->setDate(2026, 6, 15));

        $client = Client::factory()->create();
        $unitA = Equipment::factory()->create();
        $unitB = Equipment::factory()->create();

        // Spanning Apr 29 -> May 2 (2 days in Apr, 2 days in May), 2 units -> 4 eq-days in Apr, 4 eq-days in May
        $spanning = RentalRecord::factory()->create([
            'id_user' => $client->id_user,
            'order_status' => RentalStatus::Returned,
            'rental_date' => '2026-04-29',
            'max_return_date' => '2026-05-02',
            'return_date' => '2026-05-02',
            'price' => 800.00,
        ]);
        $spanning->equipment()->attach([$unitA->pin, $unitB->pin]);

        // Returned early: Jun 1 -> max Jun 20, returned Jun 3 (3 days), 1 unit -> 3 eq-days in Jun
        $returnedEarly = RentalRecord::factory()->create([
            'id_user' => $client->id_user,
            'order_status' => RentalStatus::Returned,
            'rental_date' => '2026-06-01',
            'max_return_date' => '2026-06-20',
            'return_date' => '2026-06-03',
            'price' => 300.00,
        ]);
        $returnedEarly->equipment()->attach($unitA->pin);

        // Excluded: cancelled
        $cancelled = RentalRecord::factory()->create([
            'id_user' => $client->id_user,
            'order_status' => RentalStatus::Cancelled,
            'rental_date' => '2026-06-05',
            'max_return_date' => '2026-06-10',
            'price' => 500.00,
        ]);
        $cancelled->equipment()->attach($unitA->pin);

        // Excluded: pending_payment
        $pending = RentalRecord::factory()->create([
            'id_user' => $client->id_user,
            'order_status' => RentalStatus::PendingPayment,
            'rental_date' => '2026-06-05',
            'max_return_date' => '2026-06-10',
            'price' => 500.00,
        ]);
        $pending->equipment()->attach($unitB->pin);

        $stats = app(DashboardStats::class);
        $usage = $stats->usageByMonth($client, 12);

        $this->assertCount(12, $usage['labels']);
        $this->assertSame('jul 2025', $usage['labels'][0]);
        $this->assertSame('jun 2026', $usage['labels'][11]);

        $aprIdx = array_search('abr 2026', $usage['labels'], true);
        $mayIdx = array_search('mai 2026', $usage['labels'], true);
        $junIdx = array_search('jun 2026', $usage['labels'], true);

        $this->assertSame(4, $usage['equipment_days'][$aprIdx]);
        $this->assertSame(1, $usage['rentals'][$aprIdx]);

        $this->assertSame(4, $usage['equipment_days'][$mayIdx]);
        $this->assertSame(0, $usage['rentals'][$mayIdx]);

        $this->assertSame(3, $usage['equipment_days'][$junIdx]);
        $this->assertSame(1, $usage['rentals'][$junIdx]);
    }

    public function test_average_spend_computes_exact_period_averages_and_zeros_for_new_client(): void
    {
        $this->travelTo(now()->setDate(2026, 6, 15));

        $stats = app(DashboardStats::class);

        $newClient = Client::factory()->create();
        $this->assertSame([
            'week' => 0.0,
            'month' => 0.0,
            'year' => 0.0,
            'total' => 0.0,
        ], $stats->averageSpend($newClient));

        // 14 inclusive days: Jun 2 -> Jun 15 => ceil(14/7) = 2 weeks; €700 / 2 = €350/week
        $client = Client::factory()->create();
        RentalRecord::factory()->create([
            'id_user' => $client->id_user,
            'order_status' => RentalStatus::Returned,
            'rental_date' => '2026-06-02',
            'max_return_date' => '2026-06-05',
            'return_date' => '2026-06-05',
            'price' => 400.00,
        ]);
        RentalRecord::factory()->create([
            'id_user' => $client->id_user,
            'order_status' => RentalStatus::Active,
            'rental_date' => '2026-06-10',
            'max_return_date' => '2026-06-18',
            'price' => 300.00,
        ]);
        // Cancelled rental must be ignored
        RentalRecord::factory()->create([
            'id_user' => $client->id_user,
            'order_status' => RentalStatus::Cancelled,
            'rental_date' => '2026-01-01',
            'max_return_date' => '2026-01-05',
            'price' => 9999.00,
        ]);

        $averages = $stats->averageSpend($client);
        $this->assertSame(700.0, $averages['total']);
        $this->assertSame(350.0, $averages['week']);
        $this->assertSame(700.0, $averages['month']);
        $this->assertSame(700.0, $averages['year']);
    }

    public function test_global_stats_with_null_client_aggregates_across_all_clients(): void
    {
        $this->travelTo(now()->setDate(2026, 6, 15));

        $clientA = Client::factory()->create();
        $clientB = Client::factory()->create();
        $unitA = Equipment::factory()->create();
        $unitB = Equipment::factory()->create();

        $rA = RentalRecord::factory()->create([
            'id_user' => $clientA->id_user,
            'order_status' => RentalStatus::Active,
            'rental_date' => '2026-06-01',
            'max_return_date' => '2026-06-05', // 5 days, overdue on Jun 15
            'price' => 500.00,
        ]);
        $rA->equipment()->attach($unitA->pin);

        $rB = RentalRecord::factory()->create([
            'id_user' => $clientB->id_user,
            'order_status' => RentalStatus::Reserved,
            'rental_date' => '2026-06-10',
            'max_return_date' => '2026-06-12', // 3 days
            'price' => 250.00,
        ]);
        $rB->equipment()->attach($unitB->pin);

        Order::factory()->create([
            'user' => $clientA->id_user,
            'id_record' => $rA->id_record,
            'type' => 'support',
            'status' => 'pending',
        ]);

        $stats = app(DashboardStats::class);

        $usage = $stats->usageByMonth(null, 12);
        $spend = $stats->spendByMonth(null, 12);
        $counts = $stats->statusCounts(null);

        $junIdx = array_search('jun 2026', $usage['labels'], true);

        $this->assertSame(8, $usage['equipment_days'][$junIdx]);
        $this->assertSame(2, $usage['rentals'][$junIdx]);
        $this->assertSame(750.0, $spend['amounts'][$junIdx]);

        $this->assertSame(1, $counts['active']);
        $this->assertSame(1, $counts['reserved']);
        $this->assertSame(1, $counts['overdue']);
        $this->assertSame(1, $counts['open_support']);
    }
}
