<?php

namespace Tests\Feature\Api;

use App\Enums\MedicationStatus;
use App\Events\LowStockDetectedEvent;
use App\Models\Medication;
use App\Models\Nucleus;
use App\Models\NucleusMember;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiMedicationsSchedulesConsumptionTest extends TestCase
{
    use RefreshDatabase;

    public function test_experience_and_process_meds_schedules_consumption_and_cross_nucleus_isolation(): void
    {
        Event::fake([LowStockDetectedEvent::class]);

        $editor = User::factory()->caregiver()->create();
        $nucleusA = Nucleus::factory()->create();
        NucleusMember::factory()->edit()->create(['nucleus_id' => $nucleusA->id, 'user_id' => $editor->id]);

        $nucleusB = Nucleus::factory()->create();
        $medB = Medication::factory()->create(['nucleus_id' => $nucleusB->id]);

        Sanctum::actingAs($editor);

        // Create medication via Process API
        $medRes = $this->postJson("/api/process/nuclei/{$nucleusA->id}/meds", [
            'name' => 'Brufen 400 mg',
            'dosage_quantity' => 1,
            'unit_type' => 'comprimidos',
            'total_quantity' => 6,
            'min_quantity' => 5,
        ])->assertCreated();

        $medId = $medRes->json('data.id');

        $this->getJson("/api/v1/nuclei/{$nucleusA->id}/meds")->assertOk()->assertJsonCount(1, 'data');

        // Past start_date rejected with 422
        $this->postJson("/api/v1/nuclei/{$nucleusA->id}/schedules", [
            'medication_ids' => [$medId],
            'times_to_take' => ['08:30'],
            'week_days' => [0, 1, 2, 3, 4, 5, 6],
            'start_date' => now()->subDay()->toDateString(),
        ])->assertUnprocessable();

        // Valid schedule via Process API
        $schedRes = $this->postJson("/api/process/nuclei/{$nucleusA->id}/schedules", [
            'label' => 'Manhã',
            'medication_ids' => [$medId],
            'times_to_take' => ['08:30'],
            'week_days' => [0, 1, 2, 3, 4, 5, 6],
            'start_date' => now()->toDateString(),
        ])->assertCreated();

        $scheduleId = $schedRes->json('data.id');

        // Confirm consumption via Experience API -> stock 6 -> 5 (low_stock)
        $this->postJson("/api/v1/nuclei/{$nucleusA->id}/schedules/{$scheduleId}/consumption", [])
            ->assertOk()
            ->assertJsonPath('data.status', 'confirmed');

        $this->assertSame(MedicationStatus::LowStock, Medication::find($medId)->status);
        Event::assertDispatched(LowStockDetectedEvent::class);

        // Cross-nucleus medication ID on Nucleus A returns 404; accessing Nucleus B returns 403
        $this->patchJson("/api/v1/nuclei/{$nucleusA->id}/meds/{$medB->id}", ['total_quantity' => 1])
            ->assertNotFound();
        $this->getJson("/api/v1/nuclei/{$nucleusB->id}/meds")
            ->assertForbidden();
    }
}
