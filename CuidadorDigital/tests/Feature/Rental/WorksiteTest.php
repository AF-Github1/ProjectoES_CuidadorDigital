<?php

namespace Tests\Feature\Rental;

use App\Enums\RentalStatus;
use App\Models\Client;
use App\Models\Location;
use App\Models\RentalRecord;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorksiteTest extends TestCase
{
    use RefreshDatabase;

    public function test_client_can_crud_own_worksites(): void
    {
        $client = Client::factory()->create();

        // Create
        $this->actingAs($client, 'client')
            ->get(route('client.worksites.create'))
            ->assertStatus(200);

        $this->actingAs($client, 'client')
            ->post(route('client.worksites.store'), [
                'name' => 'Obra Marina',
                'address' => 'Avenida Infante Dom Henrique 22',
                'postal_code' => '9500-150',
                'municipality' => 'Ponta Delgada',
            ])
            ->assertRedirect(route('client.worksites.index'));

        $worksite = Location::where('id_user', $client->id_user)->first();
        $this->assertNotNull($worksite);
        $this->assertSame('Obra Marina', $worksite->name);
        $this->assertSame('worksite', $worksite->type);

        // Index
        $this->actingAs($client, 'client')
            ->get(route('client.worksites.index'))
            ->assertStatus(200)
            ->assertSee('Obra Marina');

        // Edit & Update
        $this->actingAs($client, 'client')
            ->get(route('client.worksites.edit', $worksite))
            ->assertStatus(200);

        $this->actingAs($client, 'client')
            ->put(route('client.worksites.update', $worksite), [
                'name' => 'Obra Marina Fase 2',
                'address' => 'Rua da Lagoa 5',
                'postal_code' => '9560-010',
                'municipality' => 'Lagoa',
            ])
            ->assertRedirect(route('client.worksites.index'));

        $worksite->refresh();
        $this->assertSame('Obra Marina Fase 2', $worksite->name);
        $this->assertEqualsWithDelta(37.7451, (float) $worksite->latitude, 0.0001);

        // Destroy unused worksite
        $this->actingAs($client, 'client')
            ->delete(route('client.worksites.destroy', $worksite))
            ->assertRedirect(route('client.worksites.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('location', ['id_location' => $worksite->id_location]);
    }

    public function test_client_cannot_edit_update_or_delete_another_clients_worksite(): void
    {
        $owner = Client::factory()->create();
        $other = Client::factory()->create();
        $worksite = Location::factory()->worksite($owner)->create();

        $this->actingAs($other, 'client')
            ->get(route('client.worksites.edit', $worksite))
            ->assertStatus(403);

        $this->actingAs($other, 'client')
            ->put(route('client.worksites.update', $worksite), [
                'name' => 'Hack',
                'address' => 'Rua X',
                'municipality' => 'Ponta Delgada',
            ])
            ->assertStatus(403);

        $this->actingAs($other, 'client')
            ->delete(route('client.worksites.destroy', $worksite))
            ->assertStatus(403);
    }

    public function test_cannot_delete_worksite_used_by_non_terminal_rental(): void
    {
        $client = Client::factory()->create();
        $worksite = Location::factory()->worksite($client)->create();

        RentalRecord::factory()->create([
            'id_user' => $client->id_user,
            'id_location' => $worksite->id_location,
            'order_status' => RentalStatus::Reserved,
        ]);

        $this->actingAs($client, 'client')
            ->delete(route('client.worksites.destroy', $worksite))
            ->assertRedirect(route('client.worksites.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('location', ['id_location' => $worksite->id_location]);
    }
}
