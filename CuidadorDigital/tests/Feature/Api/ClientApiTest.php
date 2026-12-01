<?php

namespace Tests\Feature\Api;

use App\Enums\RentalStatus;
use App\Models\Admin;
use App\Models\Client;
use App\Models\RentalRecord;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ClientApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_lists_clients_full_updates_and_deletes_while_partial_and_client_get_403(): void
    {
        $full = Admin::factory()->full()->create();
        $partial = Admin::factory()->partial()->create();
        $client = Client::factory()->create(['name' => 'Joana API', 'email' => 'joana.api@demo.pt']);

        // Client cannot list clients (403)
        Sanctum::actingAs($client);
        $this->getJson('/api/v1/clients')->assertStatus(403);

        // Partial can list/show, gets 403 on update/destroy
        Sanctum::actingAs($partial);
        $this->getJson('/api/v1/clients')
            ->assertStatus(200)
            ->assertJsonStructure(['data' => [['id_user', 'name', 'email', 'phone', 'address']], 'links', 'meta'])
            ->assertJsonMissing(['password']);

        $this->putJson('/api/v1/clients/'.$client->id_user, [
            'name' => 'Bloqueado',
            'email' => $client->email,
            'phone' => $client->phone,
        ])->assertStatus(403);

        // Full updates client (200)
        Sanctum::actingAs($full);
        $this->putJson('/api/v1/clients/'.$client->id_user, [
            'name' => 'Joana Atualizada',
            'email' => 'joana.api@demo.pt',
            'phone' => '918111222',
            'address' => 'Rua API 1',
        ])->assertStatus(200)
            ->assertJsonPath('data.name', 'Joana Atualizada')
            ->assertJsonMissing(['password']);

        // Destroy blocked when non-terminal rental exists (422)
        $rental = RentalRecord::factory()->create([
            'id_user' => $client->id_user,
            'order_status' => RentalStatus::Reserved,
        ]);

        $this->deleteJson('/api/v1/clients/'.$client->id_user)->assertStatus(422);

        // After cancelling/removing non-terminal rental, destroy succeeds (200)
        $rental->update(['order_status' => RentalStatus::Cancelled]);
        $this->deleteJson('/api/v1/clients/'.$client->id_user)->assertStatus(200);
        $this->assertDatabaseMissing('client', ['id_user' => $client->id_user]);
    }
}
