<?php

namespace Tests\Feature\Api;

use App\Models\Admin;
use App\Models\Category;
use App\Models\Client;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CategoryApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_category_crud_and_role_permissions(): void
    {
        $partial = Admin::factory()->partial()->create();
        $readOnly = Admin::factory()->readOnly()->create();
        $client = Client::factory()->create();

        // Public index & show
        $existing = Category::factory()->create(['name' => 'Gruas']);
        $this->getJson('/api/v1/categories')
            ->assertStatus(200)
            ->assertJsonStructure(['data' => [['id_category', 'name', 'description']], 'links', 'meta']);
        $this->getJson('/api/v1/categories/'.$existing->id_category)
            ->assertStatus(200)
            ->assertJsonPath('data.name', 'Gruas');

        // Client & read-only get 403 on write
        Sanctum::actingAs($client);
        $this->postJson('/api/v1/categories', ['name' => 'Nova'])->assertStatus(403);

        Sanctum::actingAs($readOnly);
        $this->postJson('/api/v1/categories', ['name' => 'Nova'])->assertStatus(403);

        // Partial CRUD
        Sanctum::actingAs($partial);
        $created = $this->postJson('/api/v1/categories', ['name' => 'Betoneiras', 'description' => 'Mistura'])
            ->assertStatus(201);
        $id = $created->json('data.id_category');

        $this->putJson('/api/v1/categories/'.$id, ['name' => 'Betoneiras Pro'])
            ->assertStatus(200)
            ->assertJsonPath('data.name', 'Betoneiras Pro');

        $this->deleteJson('/api/v1/categories/'.$id)->assertStatus(200);
        $this->assertDatabaseMissing('category', ['id_category' => $id]);
    }
}
