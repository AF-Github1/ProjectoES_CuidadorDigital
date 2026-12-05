<?php

namespace Tests\Feature\Api;

use App\Models\Admin;
use App\Models\Client;
use App\Models\Equipment;
use App\Models\Location;
use App\Models\Technician;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TechnicianAndStatusRecordApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_technician_api_permissions_and_soft_deleted_equipment_guard(): void
    {
        $client = Client::factory()->create();
        $readOnly = Admin::factory()->readOnly()->create();
        $partial = Admin::factory()->partial()->create();

        $tech = Technician::factory()->create(['name' => 'Carlos API']);
        $base = Location::factory()->technicianBase($tech)->create();

        // Client blocked
        Sanctum::actingAs($client);
        $this->getJson('/api/v1/technicians')->assertStatus(403);

        // Read-only can read, cannot write
        Sanctum::actingAs($readOnly);
        $this->getJson('/api/v1/technicians')->assertStatus(200)->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/technicians/'.$tech->id_technician)->assertStatus(200);
        $this->deleteJson('/api/v1/technicians/'.$tech->id_technician)->assertStatus(403);

        // Soft-deleted equipment on technician base cleanly returns 422 instead of 500
        $unit = Equipment::factory()->create(['id_location' => $base->id_location]);
        $unit->delete();

        Sanctum::actingAs($partial);
        $this->deleteJson('/api/v1/technicians/'.$tech->id_technician)->assertStatus(422);

        $unit->forceDelete();
        $this->deleteJson('/api/v1/technicians/'.$tech->id_technician)->assertStatus(200);
        $this->assertDatabaseMissing('technician', ['id_technician' => $tech->id_technician]);
    }

    public function test_status_record_api_crud_and_permissions(): void
    {
        $client = Client::factory()->create();
        $readOnly = Admin::factory()->readOnly()->create();
        $partial = Admin::factory()->partial()->create();
        $unit = Equipment::factory()->create();

        Sanctum::actingAs($client);
        $this->getJson('/api/v1/status-records')->assertStatus(403);

        Sanctum::actingAs($readOnly);
        $this->getJson('/api/v1/status-records')->assertStatus(200);
        $this->postJson('/api/v1/status-records', [])->assertStatus(403);

        Sanctum::actingAs($partial);
        $created = $this->postJson('/api/v1/status-records', [
            'pin' => $unit->pin,
            'status' => 'manutenção',
            'start_date' => today()->toDateString(),
            'end_date' => today()->addDays(2)->toDateString(),
            'reason' => 'Revisão periódica via API.',
        ])->assertStatus(201);

        $id = $created->json('data.id_status_record');
        $this->assertNotNull($id);

        $this->getJson('/api/v1/status-records/'.$id)->assertStatus(200);
        $this->deleteJson('/api/v1/status-records/'.$id)->assertStatus(200);
        $this->assertDatabaseMissing('status_record', ['id_status_record' => $id]);
    }
}
