<?php

namespace Tests\Feature\Api;

use App\Enums\RentalStatus;
use App\Models\Admin;
use App\Models\AdminActionHistory;
use App\Models\Category;
use App\Models\Client;
use App\Models\Equipment;
use App\Models\Location;
use App\Models\RentalRecord;
use App\Models\Specification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class EquipmentApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_index_with_filters_and_show_return_expected_json_structure(): void
    {
        $catA = Category::factory()->create(['name' => 'Escavadoras']);
        $catB = Category::factory()->create(['name' => 'Geradores']);
        $wh = Location::factory()->warehouse()->create();

        $specA = Specification::factory()->create(['name' => 'PC-210', 'brand' => 'Komatsu', 'description' => 'Escavadora']);
        $specB = Specification::factory()->create(['name' => 'Gen-50', 'brand' => 'Himoinsa', 'description' => 'Gerador']);

        $unitFree = Equipment::factory()->create([
            'cat_code' => $specA->cat_code,
            'id_category' => $catA->id_category,
            'id_location' => $wh->id_location,
            'description' => null,
        ]);
        $unitBlocked = Equipment::factory()->create([
            'cat_code' => $specB->cat_code,
            'id_category' => $catB->id_category,
            'id_location' => $wh->id_location,
            'description' => null,
        ]);

        $rental = RentalRecord::factory()->create([
            'order_status' => RentalStatus::Reserved,
            'rental_date' => now()->addDays(2)->toDateString(),
            'max_return_date' => now()->addDays(6)->toDateString(),
        ]);
        $rental->equipment()->attach($unitBlocked->pin);

        // Filtered index
        $this->getJson('/api/v1/equipment?q=Komatsu&category='.$catA->id_category)
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.pin', $unitFree->pin)
            ->assertJsonStructure([
                'data' => [[
                    'pin',
                    'cat_code',
                    'id_category',
                    'id_location',
                    'name',
                    'daily_price',
                    'acquired_date',
                    'specification',
                    'category',
                    'location',
                ]],
                'links',
                'meta',
            ]);

        // Show
        $this->getJson('/api/v1/equipment/'.$unitFree->pin)
            ->assertStatus(200)
            ->assertJsonPath('data.pin', $unitFree->pin)
            ->assertJsonPath('data.specification.brand', 'Komatsu');

        // 404 unknown pin
        $this->getJson('/api/v1/equipment/999999')->assertStatus(404);
    }

    public function test_partial_admin_can_store_update_destroy_logged_while_read_only_and_client_get_403(): void
    {
        $partial = Admin::factory()->partial()->create();
        $readOnly = Admin::factory()->readOnly()->create();
        $client = Client::factory()->create();

        $spec = Specification::factory()->create();
        $cat = Category::factory()->create();
        $wh = Location::factory()->warehouse()->create();

        $payload = [
            'pin' => 445566,
            'cat_code' => $spec->cat_code,
            'id_category' => $cat->id_category,
            'id_location' => $wh->id_location,
            'acquired_date' => '2026-01-10',
            'description' => 'Criado via API',
        ];

        // Client gets 403
        Sanctum::actingAs($client);
        $this->postJson('/api/v1/equipment', $payload)->assertStatus(403);

        // Read-only admin gets 403
        Sanctum::actingAs($readOnly);
        $this->postJson('/api/v1/equipment', $payload)->assertStatus(403);

        // Partial admin stores (201)
        Sanctum::actingAs($partial);
        $this->postJson('/api/v1/equipment', $payload)
            ->assertStatus(201)
            ->assertJsonPath('data.pin', 445566);

        // Duplicate PIN -> 422
        $this->postJson('/api/v1/equipment', $payload)
            ->assertStatus(422)
            ->assertJsonValidationErrors('pin');

        // Update (200)
        $this->putJson('/api/v1/equipment/445566', [
            'cat_code' => $spec->cat_code,
            'id_category' => $cat->id_category,
            'id_location' => $wh->id_location,
            'acquired_date' => '2026-02-01',
            'description' => 'Atualizado via API',
        ])->assertStatus(200)
            ->assertJsonPath('data.description', 'Atualizado via API');

        // Destroy (200)
        $this->deleteJson('/api/v1/equipment/445566')->assertStatus(200);
        $this->assertDatabaseMissing('equipment', ['pin' => 445566]);

        $this->assertSame(3, AdminActionHistory::where('id_admin', $partial->id_admin)->count());
    }
}
