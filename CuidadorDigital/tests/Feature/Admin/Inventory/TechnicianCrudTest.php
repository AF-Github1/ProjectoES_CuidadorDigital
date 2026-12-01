<?php

namespace Tests\Feature\Admin\Inventory;

use App\Models\Admin;
use App\Models\AdminActionHistory;
use App\Models\Order;
use App\Models\Technician;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TechnicianCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_read_only_views_and_cannot_mutate(): void
    {
        $readOnly = Admin::factory()->readOnly()->create();
        $tech = Technician::factory()->create();

        $this->actingAs($readOnly, 'admin')->get(route('admin.technicians.index'))->assertStatus(200);
        $this->actingAs($readOnly, 'admin')->get(route('admin.technicians.show', $tech))->assertStatus(200);
        $this->actingAs($readOnly, 'admin')->post(route('admin.technicians.store'), [])->assertStatus(403);
        $this->actingAs($readOnly, 'admin')->put(route('admin.technicians.update', $tech), [])->assertStatus(403);
        $this->actingAs($readOnly, 'admin')->delete(route('admin.technicians.destroy', $tech))->assertStatus(403);
    }

    public function test_partial_crud_manages_base_location_and_guards_open_orders(): void
    {
        $partial = Admin::factory()->partial()->create();

        $this->actingAs($partial, 'admin')
            ->post(route('admin.technicians.store'), [
                'name' => 'Rui Técnico',
                'phone' => '916555444',
                'status' => 1,
                'base_name' => 'Base PDL',
                'base_address' => 'Rua da Oficina 5',
                'municipality' => 'Ponta Delgada',
            ])
            ->assertRedirect(route('admin.technicians.index'));

        $tech = Technician::where('name', 'Rui Técnico')->firstOrFail();
        $this->assertNotNull($tech->baseLocation);
        $this->assertSame('technician', $tech->baseLocation->type);

        // Validation error
        $this->actingAs($partial, 'admin')
            ->from(route('admin.technicians.edit', $tech))
            ->put(route('admin.technicians.update', $tech), ['name' => ''])
            ->assertSessionHasErrors(['name', 'phone', 'base_address']);

        // Update
        $this->actingAs($partial, 'admin')
            ->put(route('admin.technicians.update', $tech), [
                'name' => 'Rui Técnico Senior',
                'phone' => '916555999',
                'status' => 0,
                'base_name' => 'Base Lagoa',
                'base_address' => 'Rua Central 8',
                'municipality' => 'Lagoa',
            ])
            ->assertRedirect(route('admin.technicians.index'));

        $this->assertDatabaseHas('technician', ['id_technician' => $tech->id_technician, 'name' => 'Rui Técnico Senior', 'status' => 0]);

        // Guarded delete when open order assigned
        $order = Order::factory()->create(['type' => 'support', 'status' => 'approved']);
        $order->technicians()->attach($tech->id_technician);

        $this->actingAs($partial, 'admin')
            ->delete(route('admin.technicians.destroy', $tech))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('technician', ['id_technician' => $tech->id_technician]);

        // After completing order, delete succeeds
        $order->update(['status' => 'completed']);
        $this->actingAs($partial, 'admin')
            ->delete(route('admin.technicians.destroy', $tech))
            ->assertRedirect(route('admin.technicians.index'));

        $this->assertDatabaseMissing('technician', ['id_technician' => $tech->id_technician]);
        $this->assertSame(3, AdminActionHistory::where('id_admin', $partial->id_admin)->count());
    }
}
