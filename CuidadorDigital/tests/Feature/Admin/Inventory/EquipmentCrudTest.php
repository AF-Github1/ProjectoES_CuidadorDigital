<?php

namespace Tests\Feature\Admin\Inventory;

use App\Enums\RentalStatus;
use App\Models\Admin;
use App\Models\AdminActionHistory;
use App\Models\Category;
use App\Models\Equipment;
use App\Models\Location;
use App\Models\RentalRecord;
use App\Models\Specification;
use App\Models\StatusRecord;
use App\Services\DashboardStats;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EquipmentCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_read_only_can_view_index_and_show_but_gets_403_on_mutations(): void
    {
        $readOnly = Admin::factory()->readOnly()->create();
        $unit = Equipment::factory()->create();

        $this->actingAs($readOnly, 'admin')->get(route('admin.equipment.index'))->assertStatus(200);
        $this->actingAs($readOnly, 'admin')->get(route('admin.equipment.show', $unit))->assertStatus(200);

        $this->actingAs($readOnly, 'admin')->get(route('admin.equipment.create'))->assertStatus(403);
        $this->actingAs($readOnly, 'admin')->post(route('admin.equipment.store'), [])->assertStatus(403);
        $this->actingAs($readOnly, 'admin')->put(route('admin.equipment.update', $unit), [])->assertStatus(403);
        $this->actingAs($readOnly, 'admin')->delete(route('admin.equipment.destroy', $unit))->assertStatus(403);
    }

    public function test_partial_admin_crud_happy_path_with_audit_logs_and_duplicate_pin_validation(): void
    {
        $partial = Admin::factory()->partial()->create();
        $spec = Specification::factory()->create();
        $cat = Category::factory()->create();
        $wh = Location::factory()->warehouse()->create();

        // Store
        $this->actingAs($partial, 'admin')
            ->post(route('admin.equipment.store'), [
                'pin' => 880011,
                'cat_code' => $spec->cat_code,
                'id_category' => $cat->id_category,
                'id_location' => $wh->id_location,
                'acquired_date' => '2026-01-15',
                'description' => 'Unidade nova',
            ])
            ->assertRedirect(route('admin.equipment.index'));

        $this->assertDatabaseHas('equipment', ['pin' => 880011, 'description' => 'Unidade nova']);

        // Duplicate PIN fails validation
        $this->actingAs($partial, 'admin')
            ->from(route('admin.equipment.create'))
            ->post(route('admin.equipment.store'), [
                'pin' => 880011,
                'cat_code' => $spec->cat_code,
                'id_category' => $cat->id_category,
                'id_location' => $wh->id_location,
                'acquired_date' => '2026-01-15',
            ])
            ->assertSessionHasErrors('pin');

        $unit = Equipment::findOrFail(880011);

        // Update
        $this->actingAs($partial, 'admin')
            ->put(route('admin.equipment.update', $unit), [
                'cat_code' => $spec->cat_code,
                'id_category' => $cat->id_category,
                'id_location' => $wh->id_location,
                'acquired_date' => '2026-02-01',
                'description' => 'Descrição atualizada',
            ])
            ->assertRedirect(route('admin.equipment.index'));

        $this->assertDatabaseHas('equipment', ['pin' => 880011, 'description' => 'Descrição atualizada']);

        // Destroy (soft-deletes to preserve history)
        $this->actingAs($partial, 'admin')
            ->delete(route('admin.equipment.destroy', $unit))
            ->assertRedirect(route('admin.equipment.index'));

        $this->assertSoftDeleted('equipment', ['pin' => 880011]);
        $this->assertSame(3, AdminActionHistory::where('id_admin', $partial->id_admin)->count());
    }

    public function test_destroy_refused_when_equipment_has_non_terminal_rental(): void
    {
        $partial = Admin::factory()->partial()->create();
        $unit = Equipment::factory()->create();
        $rental = RentalRecord::factory()->create(['order_status' => RentalStatus::Reserved]);
        $rental->equipment()->attach($unit->pin);

        $this->actingAs($partial, 'admin')
            ->delete(route('admin.equipment.destroy', $unit))
            ->assertRedirect(route('admin.equipment.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('equipment', ['pin' => $unit->pin, 'deleted_at' => null]);
    }

    public function test_discard_preserves_historical_usage_and_status_records_while_excluding_from_active_fleet(): void
    {
        $partial = Admin::factory()->partial()->create();
        $unit = Equipment::factory()->create();

        $pastRental = RentalRecord::factory()->create([
            'order_status' => RentalStatus::Returned,
            'rental_date' => now()->subDays(10)->toDateString(),
            'max_return_date' => now()->subDays(5)->toDateString(),
            'return_date' => now()->subDays(5)->toDateString(),
        ]);
        $pastRental->equipment()->attach($unit->pin);

        $statusRecord = StatusRecord::factory()->create([
            'pin' => $unit->pin,
            'start_date' => now()->subDays(2),
            'end_date' => null,
        ]);

        $this->actingAs($partial, 'admin')
            ->delete(route('admin.equipment.destroy', $unit))
            ->assertRedirect(route('admin.equipment.index'))
            ->assertSessionHas('success');

        $this->assertSoftDeleted('equipment', ['pin' => $unit->pin]);
        $this->assertNull(Equipment::find($unit->pin));
        $this->assertDatabaseHas('equipment_order', ['pin' => $unit->pin, 'id_record' => $pastRental->id_record]);
        $this->assertDatabaseHas('status_record', ['id_status_record' => $statusRecord->id_status_record]);

        // Historical relationships still resolve discarded equipment
        $this->assertCount(1, $pastRental->fresh()->equipment);
        $this->assertSame($unit->pin, $pastRental->fresh()->equipment->first()->pin);
        $this->assertSame($unit->pin, $statusRecord->fresh()->equipment->pin);

        // Active fleet excludes discarded equipment, while usage history preserves it
        $stats = app(DashboardStats::class);
        $this->assertSame(0, $stats->fleetCounts()['total']);
        $this->assertSame(0, $stats->fleetCounts()['maintenance']);
        $this->assertGreaterThan(0, array_sum($stats->usageByMonth()['equipment_days']));

        // Category still cannot be deleted while soft-deleted equipment references it
        $this->actingAs($partial, 'admin')
            ->delete(route('admin.categories.destroy', $unit->category))
            ->assertRedirect(route('admin.categories.index'))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('category', ['id_category' => $unit->id_category]);
    }

    public function test_only_full_admin_can_purge_equipment_and_its_associations(): void
    {
        $this->withoutVite();

        $readOnly = Admin::factory()->readOnly()->create();
        $partial = Admin::factory()->partial()->create();
        $full = Admin::factory()->full()->create();

        $unit = Equipment::factory()->create();
        $pastRental = RentalRecord::factory()->create(['order_status' => RentalStatus::Returned]);
        $pastRental->equipment()->attach($unit->pin);
        $statusRecord = StatusRecord::factory()->create(['pin' => $unit->pin]);

        $unit->delete();

        // Discarded equipment is visible in admin discarded tab and show page
        $this->actingAs($full, 'admin')
            ->get(route('admin.equipment.index', ['show' => 'discarded']))
            ->assertStatus(200)
            ->assertSee((string) $unit->pin)
            ->assertSee('Descartado');

        $this->actingAs($full, 'admin')
            ->get(route('admin.equipment.show', $unit))
            ->assertStatus(200)
            ->assertSee('Purgar permanentemente');

        $this->actingAs($readOnly, 'admin')
            ->delete(route('admin.equipment.purge', $unit))
            ->assertStatus(403);

        $this->actingAs($partial, 'admin')
            ->delete(route('admin.equipment.purge', $unit))
            ->assertStatus(403);

        $this->actingAs($full, 'admin')
            ->delete(route('admin.equipment.purge', $unit))
            ->assertRedirect(route('admin.equipment.index', ['show' => 'discarded']))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('equipment', ['pin' => $unit->pin]);
        $this->assertDatabaseMissing('equipment_order', ['pin' => $unit->pin]);
        $this->assertDatabaseMissing('status_record', ['id_status_record' => $statusRecord->id_status_record]);
        $this->assertSame(1, AdminActionHistory::where('id_admin', $full->id_admin)->count());
    }

    public function test_inventory_manager_can_restore_discarded_equipment_while_read_only_gets_403(): void
    {
        $readOnly = Admin::factory()->readOnly()->create();
        $partial = Admin::factory()->partial()->create();
        $unit = Equipment::factory()->create();
        $unit->delete();

        $this->actingAs($readOnly, 'admin')
            ->post(route('admin.equipment.restore', $unit))
            ->assertStatus(403);

        $this->actingAs($partial, 'admin')
            ->post(route('admin.equipment.restore', $unit))
            ->assertRedirect(route('admin.equipment.show', $unit))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('equipment', ['pin' => $unit->pin, 'deleted_at' => null]);
        $this->assertSame(1, AdminActionHistory::where('id_admin', $partial->id_admin)->count());
    }
}
