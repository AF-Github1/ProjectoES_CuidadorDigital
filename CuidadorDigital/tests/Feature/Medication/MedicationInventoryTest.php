<?php

namespace Tests\Feature\Medication;

use App\Enums\MedicationStatus;
use App\Enums\NucleusPermission;
use App\Models\Medication;
use App\Models\Nucleus;
use App\Models\NucleusMember;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MedicationInventoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_editor_can_create_update_and_delete_medications_with_inline_schedule(): void
    {
        $editor = User::factory()->caregiver()->create();
        $nucleus = Nucleus::factory()->create();
        NucleusMember::factory()->edit()->create([
            'nucleus_id' => $nucleus->id,
            'user_id' => $editor->id,
        ]);

        $this->actingAs($editor)->withSession(['active_nucleus_id' => $nucleus->id])->get(route('inventory.index'))->assertOk();
        $this->actingAs($editor)->withSession(['active_nucleus_id' => $nucleus->id])->get(route('inventory.create'))->assertOk();

        $this->actingAs($editor)
            ->withSession(['active_nucleus_id' => $nucleus->id])
            ->post(route('inventory.store'), [
                'name' => 'Ben-u-ron 1000 mg',
                'dosage_quantity' => 1,
                'unit_type' => 'comprimidos',
                'total_quantity' => 24,
                'min_quantity' => 5,
                'expiry_date' => now()->addYear()->toDateString(),
                'week_days' => [0, 1, 2, 3, 4, 5, 6],
                'times_to_take' => ['08:30', '20:30'],
                'start_date' => now()->toDateString(),
            ])
            ->assertRedirect(route('inventory.index'));

        $medication = Medication::where('name', 'Ben-u-ron 1000 mg')->firstOrFail();
        $this->assertSame(MedicationStatus::Normal, $medication->status);
        $this->assertCount(1, $medication->schedules);
        $this->assertCount(2, $medication->doseLogs);

        // Update stock to low_stock
        $this->actingAs($editor)
            ->withSession(['active_nucleus_id' => $nucleus->id])
            ->patch(route('inventory.update', $medication), ['total_quantity' => 4])
            ->assertRedirect(route('inventory.index'));
        $this->assertSame(MedicationStatus::LowStock, $medication->fresh()->status);

        // Update stock to out_of_stock
        $this->actingAs($editor)
            ->withSession(['active_nucleus_id' => $nucleus->id])
            ->patch(route('inventory.update', $medication), ['total_quantity' => 0])
            ->assertRedirect(route('inventory.index'));
        $this->assertSame(MedicationStatus::OutOfStock, $medication->fresh()->status);

        // Update expiry to past -> expired
        $this->actingAs($editor)
            ->withSession(['active_nucleus_id' => $nucleus->id])
            ->patch(route('inventory.update', $medication), [
                'total_quantity' => 15,
                'expiry_date' => now()->subDay()->toDateString(),
            ])
            ->assertRedirect(route('inventory.index'));
        $this->assertSame(MedicationStatus::Expired, $medication->fresh()->status);

        // Delete medication
        $this->actingAs($editor)
            ->withSession(['active_nucleus_id' => $nucleus->id])
            ->delete(route('inventory.destroy', $medication))
            ->assertRedirect(route('inventory.index'));
        $this->assertDatabaseMissing('medications', ['id' => $medication->id]);
    }

    public function test_basic_member_and_cross_nucleus_users_are_denied_with_403(): void
    {
        $basic = User::factory()->caregiver()->create();
        $nucleusA = Nucleus::factory()->create();
        NucleusMember::factory()->create([
            'nucleus_id' => $nucleusA->id,
            'user_id' => $basic->id,
            'permission' => NucleusPermission::Basic,
        ]);

        $medA = Medication::factory()->create(['nucleus_id' => $nucleusA->id]);

        // Basic can view inventory, cannot create/update/delete
        $this->actingAs($basic)->withSession(['active_nucleus_id' => $nucleusA->id])->get(route('inventory.index'))->assertOk();
        $this->actingAs($basic)->withSession(['active_nucleus_id' => $nucleusA->id])->get(route('inventory.create'))->assertForbidden();
        $this->actingAs($basic)->withSession(['active_nucleus_id' => $nucleusA->id])->post(route('inventory.store'), [
            'name' => 'Teste',
            'dosage_quantity' => 1,
            'unit_type' => 'comprimidos',
            'total_quantity' => 10,
            'min_quantity' => 2,
        ])->assertForbidden();
        $this->actingAs($basic)->withSession(['active_nucleus_id' => $nucleusA->id])->patch(route('inventory.update', $medA), ['total_quantity' => 2])->assertForbidden();
        $this->actingAs($basic)->withSession(['active_nucleus_id' => $nucleusA->id])->delete(route('inventory.destroy', $medA))->assertForbidden();

        // Editor of Nucleus B cannot update or delete Medication from Nucleus A
        $editorB = User::factory()->caregiver()->create();
        $nucleusB = Nucleus::factory()->create();
        NucleusMember::factory()->edit()->create([
            'nucleus_id' => $nucleusB->id,
            'user_id' => $editorB->id,
        ]);

        $this->actingAs($editorB)
            ->withSession(['active_nucleus_id' => $nucleusB->id])
            ->patch(route('inventory.update', $medA), ['total_quantity' => 1])
            ->assertForbidden();
        $this->actingAs($editorB)
            ->withSession(['active_nucleus_id' => $nucleusB->id])
            ->delete(route('inventory.destroy', $medA))
            ->assertForbidden();
    }
}
