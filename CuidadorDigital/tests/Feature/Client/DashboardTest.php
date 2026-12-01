<?php

namespace Tests\Feature\Client;

use App\Enums\RentalStatus;
use App\Models\Admin;
use App\Models\Client;
use App\Models\Equipment;
use App\Models\RentalRecord;
use App\Models\Specification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_client_sees_dashboard_with_12_month_usage_chart_and_only_own_equipment(): void
    {
        $client = Client::factory()->create(['name' => 'Ana Soares']);
        $otherClient = Client::factory()->create();

        $ownSpec = Specification::factory()->create(['name' => 'Escavadora Propria', 'brand' => 'Komatsu']);
        $otherSpec = Specification::factory()->create(['name' => 'Grua Alheia', 'brand' => 'Liebherr']);

        $ownUnit = Equipment::factory()->create(['cat_code' => $ownSpec->cat_code]);
        $otherUnit = Equipment::factory()->create(['cat_code' => $otherSpec->cat_code]);

        $ownRental = RentalRecord::factory()->create([
            'id_user' => $client->id_user,
            'order_status' => RentalStatus::Active,
            'rental_date' => now()->subDays(3)->toDateString(),
            'max_return_date' => now()->addDays(4)->toDateString(),
            'price' => 640.00,
        ]);
        $ownRental->equipment()->attach($ownUnit->pin);

        $otherRental = RentalRecord::factory()->create([
            'id_user' => $otherClient->id_user,
            'order_status' => RentalStatus::Active,
            'rental_date' => now()->subDays(2)->toDateString(),
            'max_return_date' => now()->addDays(5)->toDateString(),
            'price' => 900.00,
        ]);
        $otherRental->equipment()->attach($otherUnit->pin);

        $response = $this->actingAs($client, 'client')->get(route('client.dashboard'));

        $response->assertStatus(200);
        $response->assertViewHas('usage', function (array $usage): bool {
            return count($usage['labels']) === 12
                && count($usage['equipment_days']) === 12
                && count($usage['rentals']) === 12;
        });
        $response->assertSee('data-chart', false);
        $response->assertSee('Ana Soares');
        $response->assertSee('Escavadora Propria Komatsu');
        $response->assertDontSee('Grua Alheia Liebherr');
    }

    public function test_new_client_sees_empty_state_and_zero_averages(): void
    {
        $client = Client::factory()->create();

        $response = $this->actingAs($client, 'client')->get(route('client.dashboard'));

        $response->assertStatus(200);
        $response->assertSee('Ainda não tem alugueres');
        $response->assertSee('0,00 €');
    }

    public function test_guest_is_redirected_and_admin_cannot_open_client_dashboard(): void
    {
        $this->get(route('client.dashboard'))->assertRedirect(route('login'));

        $admin = Admin::factory()->full()->create();
        $this->actingAs($admin, 'admin')
            ->get(route('client.dashboard'))
            ->assertStatus(403);
    }
}
