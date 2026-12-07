<?php

namespace Tests\Feature\Medication;

use App\Enums\NucleusPermission;
use App\Models\Medication;
use App\Models\Nucleus;
use App\Models\NucleusMember;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ScheduleManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_editor_can_create_multi_medication_schedule_and_materializes_today(): void
    {
        $editor = User::factory()->caregiver()->create();
        $nucleus = Nucleus::factory()->create();
        NucleusMember::factory()->edit()->create([
            'nucleus_id' => $nucleus->id,
            'user_id' => $editor->id,
        ]);

        $med1 = Medication::factory()->create(['nucleus_id' => $nucleus->id, 'name' => 'Ben-u-ron']);
        $med2 = Medication::factory()->create(['nucleus_id' => $nucleus->id, 'name' => 'Omeprazol']);

        $this->actingAs($editor)->withSession(['active_nucleus_id' => $nucleus->id])->get(route('schedules.create'))->assertOk();

        $this->actingAs($editor)
            ->withSession(['active_nucleus_id' => $nucleus->id])
            ->post(route('schedules.store'), [
                'label' => 'Pequeno-almoço',
                'medication_ids' => [$med1->id, $med2->id],
                'times_to_take' => ['08:30'],
                'week_days' => [0, 1, 2, 3, 4, 5, 6],
                'start_date' => now()->toDateString(),
            ])
            ->assertRedirect(route('inventory.index', ['tab' => 'regimes']));

        $schedule = Schedule::where('label', 'Pequeno-almoço')->firstOrFail();
        $this->assertCount(2, $schedule->medications);
        $this->assertCount(2, $schedule->doseLogs);
    }

    public function test_schedule_rejects_past_start_date_and_cross_nucleus_medication_ids(): void
    {
        $editor = User::factory()->caregiver()->create();
        $nucleusA = Nucleus::factory()->create();
        NucleusMember::factory()->edit()->create([
            'nucleus_id' => $nucleusA->id,
            'user_id' => $editor->id,
        ]);
        $medA = Medication::factory()->create(['nucleus_id' => $nucleusA->id]);

        $nucleusB = Nucleus::factory()->create();
        $medB = Medication::factory()->create(['nucleus_id' => $nucleusB->id]);

        // Past start_date -> 422 via JSON
        $this->actingAs($editor)
            ->withSession(['active_nucleus_id' => $nucleusA->id])
            ->postJson(route('schedules.store'), [
                'medication_ids' => [$medA->id],
                'times_to_take' => ['08:30'],
                'week_days' => [1, 2, 3],
                'start_date' => now()->subDay()->toDateString(),
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('start_date');

        // Cross-nucleus medication ID -> 422
        $this->actingAs($editor)
            ->withSession(['active_nucleus_id' => $nucleusA->id])
            ->postJson(route('schedules.store'), [
                'medication_ids' => [$medB->id],
                'times_to_take' => ['08:30'],
                'week_days' => [1, 2, 3],
                'start_date' => now()->toDateString(),
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('medication_ids');
    }

    public function test_basic_member_cannot_create_or_delete_schedules(): void
    {
        $basic = User::factory()->caregiver()->create();
        $nucleus = Nucleus::factory()->create();
        NucleusMember::factory()->create([
            'nucleus_id' => $nucleus->id,
            'user_id' => $basic->id,
            'permission' => NucleusPermission::Basic,
        ]);
        $med = Medication::factory()->create(['nucleus_id' => $nucleus->id]);
        $schedule = Schedule::factory()->create(['nucleus_id' => $nucleus->id]);

        $this->actingAs($basic)->withSession(['active_nucleus_id' => $nucleus->id])->get(route('schedules.create'))->assertForbidden();
        $this->actingAs($basic)->withSession(['active_nucleus_id' => $nucleus->id])->post(route('schedules.store'), [
            'medication_ids' => [$med->id],
            'times_to_take' => ['09:00'],
            'week_days' => [1],
            'start_date' => now()->toDateString(),
        ])->assertForbidden();
        $this->actingAs($basic)->withSession(['active_nucleus_id' => $nucleus->id])->delete(route('schedules.destroy', $schedule))->assertForbidden();
    }
}
