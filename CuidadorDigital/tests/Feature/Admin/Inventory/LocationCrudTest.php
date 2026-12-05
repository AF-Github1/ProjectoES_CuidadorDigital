<?php

namespace Tests\Feature\Admin\Inventory;

use App\Models\Admin;
use App\Models\AdminActionHistory;
use App\Models\Equipment;
use App\Models\Location;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocationCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_read_only_views_and_cannot_mutate(): void
    {
        $readOnly = Admin::factory()->readOnly()->create();
        $wh = Location::factory()->warehouse()->create();

        $this->actingAs($readOnly, 'admin')->get(route('admin.locations.index'))->assertStatus(200);
        $this->actingAs($readOnly, 'admin')->get(route('admin.locations.show', $wh))->assertStatus(200);
        $this->actingAs($readOnly, 'admin')->post(route('admin.locations.store'), [])->assertStatus(403);
        $this->actingAs($readOnly, 'admin')->put(route('admin.locations.update', $wh), [])->assertStatus(403);
        $this->actingAs($readOnly, 'admin')->delete(route('admin.locations.destroy', $wh))->assertStatus(403);
    }

    public function test_partial_crud_validation_and_guarded_delete(): void
    {
        $partial = Admin::factory()->partial()->create();

        // Store warehouse
        $this->actingAs($partial, 'admin')
            ->post(route('admin.locations.store'), [
                'name' => 'Armazém Nordeste',
                'address' => 'Rua do Parque 1',
                'postal_code' => '9630-100',
                'type' => 'warehouse',
                'latitude' => 37.8317,
                'longitude' => -25.1456,
            ])
            ->assertRedirect(route('admin.locations.index'));

        $loc = Location::where('name', 'Armazém Nordeste')->firstOrFail();

        // Validation: technician type requires id_technician
        $this->actingAs($partial, 'admin')
            ->from(route('admin.locations.create'))
            ->post(route('admin.locations.store'), [
                'name' => 'Base Sem Técnico',
                'address' => 'Rua X',
                'type' => 'technician',
                'latitude' => 37.74,
                'longitude' => -25.67,
            ])
            ->assertSessionHasErrors('id_technician');

        // Update
        $this->actingAs($partial, 'admin')
            ->put(route('admin.locations.update', $loc), [
                'name' => 'Armazém Nordeste Central',
                'address' => 'Rua do Parque 2',
                'postal_code' => '9630-100',
                'type' => 'warehouse',
                'latitude' => 37.8317,
                'longitude' => -25.1456,
            ])
            ->assertRedirect(route('admin.locations.index'));

        $this->assertDatabaseHas('location', ['id_location' => $loc->id_location, 'name' => 'Armazém Nordeste Central']);

        // Guarded delete when equipment sits there
        $unit = Equipment::factory()->create(['id_location' => $loc->id_location]);
        $this->actingAs($partial, 'admin')
            ->delete(route('admin.locations.destroy', $loc))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('location', ['id_location' => $loc->id_location]);

        // Soft-deleted equipment still blocks deletion (restrictOnDelete FK)
        $unit->delete();
        $this->actingAs($partial, 'admin')
            ->delete(route('admin.locations.destroy', $loc))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('location', ['id_location' => $loc->id_location]);

        $unit->forceDelete();
        $this->actingAs($partial, 'admin')
            ->delete(route('admin.locations.destroy', $loc))
            ->assertRedirect(route('admin.locations.index'));

        $this->assertDatabaseMissing('location', ['id_location' => $loc->id_location]);
        $this->assertSame(3, AdminActionHistory::where('id_admin', $partial->id_admin)->count());
    }
}
