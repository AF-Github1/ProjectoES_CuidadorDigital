<?php

namespace Tests\Feature\Admin;

use App\Enums\RentalStatus;
use App\Models\Admin;
use App\Models\Client;
use App\Models\Equipment;
use App\Models\RentalRecord;
use App\Models\StatusRecord;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_three_admin_profiles_access_dashboard_while_client_gets_403_and_guest_redirects(): void
    {
        $this->get(route('admin.dashboard'))
            ->assertRedirect(route('login'));

        $admins = [
            Admin::factory()->full()->create(),
            Admin::factory()->partial()->create(),
            Admin::factory()->readOnly()->create(),
        ];

        foreach ($admins as $admin) {
            $this->actingAs($admin, 'admin')
                ->get(route('admin.dashboard'))
                ->assertStatus(200)
                ->assertViewHas('usage', fn (array $usage): bool => count($usage['labels']) === 12);
        }

        $client = Client::factory()->create();
        $this->actingAs($client, 'client')
            ->get(route('admin.dashboard'))
            ->assertStatus(403);
    }

    public function test_dashboard_stats_match_controlled_fixture_and_client_search_filters(): void
    {
        $admin = Admin::factory()->full()->create();

        $clientAlpha = Client::factory()->create(['name' => 'Alpha Construções', 'email' => 'alpha@obra.pt']);
        $clientBeta = Client::factory()->create(['name' => 'Beta Engenharia', 'email' => 'beta@obra.pt']);

        // 3 units: 1 active (today), 1 maintenance (today), 1 available
        $unitRented = Equipment::factory()->create();
        $unitMaint = Equipment::factory()->create();
        Equipment::factory()->create();

        $activeRental = RentalRecord::factory()->create([
            'id_user' => $clientAlpha->id_user,
            'order_status' => RentalStatus::Active,
            'rental_date' => now()->subDays(5)->toDateString(),
            'max_return_date' => now()->addDays(2)->toDateString(),
            'price' => 500.00,
        ]);
        $activeRental->equipment()->attach($unitRented->pin);

        // Overdue active rental (not covering today's date range, so not counted as rented today, counted as overdue)
        RentalRecord::factory()->create([
            'id_user' => $clientBeta->id_user,
            'order_status' => RentalStatus::Active,
            'rental_date' => now()->subDays(10)->toDateString(),
            'max_return_date' => now()->subDays(2)->toDateString(),
            'price' => 300.00,
        ]);

        StatusRecord::factory()->open()->create([
            'pin' => $unitMaint->pin,
            'start_date' => now()->subHour(),
        ]);

        $response = $this->actingAs($admin, 'admin')->get(route('admin.dashboard'));

        $response->assertStatus(200);
        $response->assertViewHas('fleet', [
            'total' => 3,
            'available' => 1,
            'rented' => 1,
            'maintenance' => 1,
        ]);
        $response->assertViewHas('counts', fn (array $counts): bool => $counts['active'] === 2 && $counts['overdue'] === 1);
        $response->assertSee('Alpha Construções');
        $response->assertSee('Beta Engenharia');

        // Search filter on client list widget
        $filtered = $this->actingAs($admin, 'admin')
            ->get(route('admin.dashboard', ['q' => 'Alpha']));

        $filtered->assertStatus(200);
        $filtered->assertViewHas('clients', function ($paginator) use ($clientAlpha): bool {
            return $paginator->total() === 1
                && $paginator->items()[0]['client']->id_user === $clientAlpha->id_user;
        });
        $filtered->assertSee('Alpha Construções');
    }

    public function test_graph_checkboxes_default_to_both_and_support_active_only_discarded_only_and_none(): void
    {
        $this->withoutVite();
        $this->travelTo(now()->setDate(2026, 6, 15));

        $admin = Admin::factory()->full()->create();
        $client = Client::factory()->create();
        $activeUnit = Equipment::factory()->create();
        $discardedUnit = Equipment::factory()->create();

        $rActive = RentalRecord::factory()->create([
            'id_user' => $client->id_user,
            'order_status' => RentalStatus::Returned,
            'rental_date' => '2026-06-01',
            'max_return_date' => '2026-06-03',
            'return_date' => '2026-06-03',
            'price' => 300.00,
        ]);
        $rActive->equipment()->attach($activeUnit->pin);

        $rDiscarded = RentalRecord::factory()->create([
            'id_user' => $client->id_user,
            'order_status' => RentalStatus::Returned,
            'rental_date' => '2026-06-05',
            'max_return_date' => '2026-06-09',
            'return_date' => '2026-06-09',
            'price' => 500.00,
        ]);
        $rDiscarded->equipment()->attach($discardedUnit->pin);
        $discardedUnit->delete();

        // 1. Default on open: both checkboxes checked, both active & discarded series present
        $defaultRes = $this->actingAs($admin, 'admin')->get(route('admin.dashboard'));
        $defaultRes->assertStatus(200)
            ->assertViewHas('includeActive', true)
            ->assertViewHas('includeDiscarded', true)
            ->assertViewHas('revenue', fn (array $r): bool => $r['this_month'] === 800.0)
            ->assertViewHas('usageChartConfig', fn (array $cfg): bool => count($cfg['data']['datasets']) === 3)
            ->assertViewHas('revenueChartConfig', fn (array $cfg): bool => count($cfg['data']['datasets']) === 2)
            ->assertViewHas('topCategoriesChartConfig', fn (array $cfg): bool => count($cfg['data']['datasets']) === 2);

        // 2. Active only
        $activeRes = $this->actingAs($admin, 'admin')->get(route('admin.dashboard', [
            'tab' => 'stats',
            'eq_filter' => 1,
            'include_active' => 1,
        ]));
        $activeRes->assertStatus(200)
            ->assertViewHas('activeTab', 'stats')
            ->assertViewHas('includeActive', true)
            ->assertViewHas('includeDiscarded', false)
            ->assertViewHas('revenue', fn (array $r): bool => $r['this_month'] === 300.0)
            ->assertViewHas('usageChartConfig', fn (array $cfg): bool => count($cfg['data']['datasets']) === 2
                && $cfg['data']['datasets'][0]['data'][11] === 3)
            ->assertViewHas('revenueChartConfig', fn (array $cfg): bool => count($cfg['data']['datasets']) === 1);

        // 3. Discarded only
        $discardedRes = $this->actingAs($admin, 'admin')->get(route('admin.dashboard', [
            'tab' => 'stats',
            'eq_filter' => 1,
            'include_discarded' => 1,
        ]));
        $discardedRes->assertStatus(200)
            ->assertViewHas('includeActive', false)
            ->assertViewHas('includeDiscarded', true)
            ->assertViewHas('revenue', fn (array $r): bool => $r['this_month'] === 500.0)
            ->assertViewHas('usageChartConfig', fn (array $cfg): bool => count($cfg['data']['datasets']) === 2
                && $cfg['data']['datasets'][0]['data'][11] === 5)
            ->assertViewHas('revenueChartConfig', fn (array $cfg): bool => count($cfg['data']['datasets']) === 1);

        // 4. Neither checked (none)
        $noneRes = $this->actingAs($admin, 'admin')->get(route('admin.dashboard', [
            'tab' => 'stats',
            'eq_filter' => 1,
        ]));
        $noneRes->assertStatus(200)
            ->assertViewHas('includeActive', false)
            ->assertViewHas('includeDiscarded', false)
            ->assertViewHas('revenue', fn (array $r): bool => $r['this_month'] === 0.0 && $r['last_12_months'] === 0.0)
            ->assertViewHas('usageChartConfig', fn (array $cfg): bool => $cfg['data']['datasets'] === [])
            ->assertViewHas('revenueChartConfig', fn (array $cfg): bool => $cfg['data']['datasets'] === [])
            ->assertViewHas('topCategoriesChartConfig', fn (array $cfg): bool => $cfg['data']['datasets'] === [])
            ->assertSee('Nenhum estado selecionado');
    }
}
