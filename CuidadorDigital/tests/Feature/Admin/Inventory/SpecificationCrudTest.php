<?php

namespace Tests\Feature\Admin\Inventory;

use App\Models\Admin;
use App\Models\AdminActionHistory;
use App\Models\Equipment;
use App\Models\Specification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SpecificationCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_read_only_views_and_cannot_mutate(): void
    {
        $readOnly = Admin::factory()->readOnly()->create();
        $spec = Specification::factory()->create();

        $this->actingAs($readOnly, 'admin')->get(route('admin.specifications.index'))->assertStatus(200);
        $this->actingAs($readOnly, 'admin')->get(route('admin.specifications.show', $spec))->assertStatus(200);
        $this->actingAs($readOnly, 'admin')->post(route('admin.specifications.store'), [])->assertStatus(403);
        $this->actingAs($readOnly, 'admin')->put(route('admin.specifications.update', $spec), [])->assertStatus(403);
        $this->actingAs($readOnly, 'admin')->delete(route('admin.specifications.destroy', $spec))->assertStatus(403);
    }

    public function test_partial_crud_duplicate_validation_and_guarded_delete(): void
    {
        $partial = Admin::factory()->partial()->create();

        $this->actingAs($partial, 'admin')
            ->post(route('admin.specifications.store'), [
                'cat_code' => 77001,
                'name' => 'Escavadora ZX',
                'brand' => 'Hitachi',
                'weight' => 14500,
                'dimension' => '8m x 2.5m x 2.9m',
                'consumption_type' => 'Diesel',
                'time_price' => 240.00,
                'description' => 'Modelo de teste',
            ])
            ->assertRedirect(route('admin.specifications.index'));

        $this->assertDatabaseHas('specification', ['cat_code' => 77001, 'name' => 'Escavadora ZX']);

        // Duplicate cat_code fails
        $this->actingAs($partial, 'admin')
            ->from(route('admin.specifications.create'))
            ->post(route('admin.specifications.store'), [
                'cat_code' => 77001,
                'name' => 'Outro',
                'brand' => 'Brand',
                'weight' => 100,
                'dimension' => '1m',
                'consumption_type' => 'Elétrico',
                'time_price' => 50,
            ])
            ->assertSessionHasErrors('cat_code');

        $spec = Specification::findOrFail(77001);

        // Update
        $this->actingAs($partial, 'admin')
            ->put(route('admin.specifications.update', $spec), [
                'name' => 'Escavadora ZX-2',
                'brand' => 'Hitachi',
                'weight' => 15000,
                'dimension' => '8m x 2.5m x 2.9m',
                'consumption_type' => 'Diesel',
                'time_price' => 260.00,
            ])
            ->assertRedirect(route('admin.specifications.index'));

        $this->assertDatabaseHas('specification', ['cat_code' => 77001, 'name' => 'Escavadora ZX-2']);

        // Guarded delete when equipment uses it
        $unit = Equipment::factory()->create(['cat_code' => 77001]);
        $this->actingAs($partial, 'admin')
            ->delete(route('admin.specifications.destroy', $spec))
            ->assertRedirect(route('admin.specifications.index'))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('specification', ['cat_code' => 77001]);

        // Soft-deleted equipment still blocks deletion (restrictOnDelete FK)
        $unit->delete();
        $this->actingAs($partial, 'admin')
            ->delete(route('admin.specifications.destroy', $spec))
            ->assertRedirect(route('admin.specifications.index'))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('specification', ['cat_code' => 77001]);

        // After permanently removing unit, destroy succeeds
        $unit->forceDelete();
        $this->actingAs($partial, 'admin')
            ->delete(route('admin.specifications.destroy', $spec))
            ->assertRedirect(route('admin.specifications.index'));

        $this->assertDatabaseMissing('specification', ['cat_code' => 77001]);
        $this->assertSame(3, AdminActionHistory::where('id_admin', $partial->id_admin)->count());
    }
}
