<?php

namespace Tests\Feature\Api;

use App\Models\Admin;
use App\Models\Client;
use App\Models\Specification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SpecificationApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_specification_crud_and_role_permissions(): void
    {
        $partial = Admin::factory()->partial()->create();
        $readOnly = Admin::factory()->readOnly()->create();
        $client = Client::factory()->create();

        $existing = Specification::factory()->create();
        $this->getJson('/api/v1/specifications')
            ->assertStatus(200)
            ->assertJsonStructure(['data' => [['cat_code', 'name', 'brand', 'weight', 'dimension', 'consumption_type', 'time_price']], 'links', 'meta']);
        $this->getJson('/api/v1/specifications/'.$existing->cat_code)->assertStatus(200);

        $payload = [
            'cat_code' => 55001,
            'name' => 'Mini D10',
            'brand' => 'Kubota',
            'weight' => 1800,
            'dimension' => '3m x 1.2m x 2.1m',
            'consumption_type' => 'Diesel',
            'time_price' => 95.00,
        ];

        Sanctum::actingAs($client);
        $this->postJson('/api/v1/specifications', $payload)->assertStatus(403);

        Sanctum::actingAs($readOnly);
        $this->postJson('/api/v1/specifications', $payload)->assertStatus(403);

        Sanctum::actingAs($partial);
        $this->postJson('/api/v1/specifications', $payload)->assertStatus(201);

        $this->putJson('/api/v1/specifications/55001', array_merge($payload, ['time_price' => 105.00]))
            ->assertStatus(200)
            ->assertJsonPath('data.time_price', 105);

        $this->deleteJson('/api/v1/specifications/55001')->assertStatus(200);
        $this->assertDatabaseMissing('specification', ['cat_code' => 55001]);
    }
}
