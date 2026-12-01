<?php

namespace Tests\Feature\Api;

use App\Models\Admin;
use App\Models\Client;
use App\Models\Location;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class LocationApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_location_crud_and_role_permissions(): void
    {
        $partial = Admin::factory()->partial()->create();
        $readOnly = Admin::factory()->readOnly()->create();
        $client = Client::factory()->create();

        $warehouse = Location::factory()->warehouse()->create(['name' => 'Armazém Sul']);
        $worksite = Location::factory()->worksite($client)->create(['name' => 'Obra Privada']);

        // Public index returns warehouses only
        $this->getJson('/api/v1/locations')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id_location', $warehouse->id_location)
            ->assertJsonStructure(['data' => [['id_location', 'name', 'address', 'type', 'latitude', 'longitude']], 'links', 'meta']);

        $payload = [
            'name' => 'Armazém Norte',
            'address' => 'Estrada Regional 10',
            'postal_code' => '9600-100',
            'type' => 'warehouse',
            'latitude' => 37.8210,
            'longitude' => -25.5214,
        ];

        Sanctum::actingAs($client);
        $this->postJson('/api/v1/locations', $payload)->assertStatus(403);

        Sanctum::actingAs($readOnly);
        $this->postJson('/api/v1/locations', $payload)->assertStatus(403);

        Sanctum::actingAs($partial);
        $created = $this->postJson('/api/v1/locations', $payload)->assertStatus(201);
        $id = $created->json('data.id_location');

        $this->putJson('/api/v1/locations/'.$id, array_merge($payload, ['name' => 'Armazém Norte II']))
            ->assertStatus(200)
            ->assertJsonPath('data.name', 'Armazém Norte II');

        // Cannot delete client worksite here (422)
        $this->deleteJson('/api/v1/locations/'.$worksite->id_location)->assertStatus(422);

        $this->deleteJson('/api/v1/locations/'.$id)->assertStatus(200);
        $this->assertDatabaseMissing('location', ['id_location' => $id]);
    }
}
