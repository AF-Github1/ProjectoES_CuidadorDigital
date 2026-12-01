<?php

namespace Tests\Feature\Admin;

use App\Models\Admin;
use App\Models\AdminActionHistory;
use App\Models\Order;
use App\Models\Technician;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminOrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_partial_admin_can_resolve_orders_and_reassign_technicians_with_audit_log(): void
    {
        $partial = Admin::factory()->partial()->create();
        $techA = Technician::factory()->create(['name' => 'Técnico Um', 'status' => 1]);
        $techB = Technician::factory()->create(['name' => 'Técnico Dois', 'status' => 1]);

        $order = Order::factory()->create([
            'type' => 'support',
            'status' => 'pending',
            'technician' => null,
        ]);

        // Index & Show
        $this->actingAs($partial, 'admin')
            ->get(route('admin.orders.index', ['type' => 'support', 'status' => 'pending']))
            ->assertStatus(200)
            ->assertSee('#'.$order->id);

        $this->actingAs($partial, 'admin')
            ->get(route('admin.orders.show', $order))
            ->assertStatus(200)
            ->assertSee('Técnico Um');

        // Approve and assign 2 technicians
        $this->actingAs($partial, 'admin')
            ->put(route('admin.orders.update', $order), [
                'status' => 'approved',
                'technicians' => [$techA->id_technician, $techB->id_technician],
            ])
            ->assertRedirect(route('admin.orders.show', $order));

        $order->refresh();
        $this->assertSame('approved', $order->status);
        $this->assertSame($techA->id_technician, $order->technician);
        $this->assertEqualsCanonicalizing(
            [$techA->id_technician, $techB->id_technician],
            $order->technicians()->pluck('technician.id_technician')->all()
        );

        // Complete
        $this->actingAs($partial, 'admin')
            ->put(route('admin.orders.update', $order), [
                'status' => 'completed',
                'technicians' => [$techB->id_technician],
            ])
            ->assertRedirect(route('admin.orders.show', $order));

        $order->refresh();
        $this->assertSame('completed', $order->status);
        $this->assertSame($techB->id_technician, $order->technician);

        // Reject another order
        $order2 = Order::factory()->create(['type' => 'support', 'status' => 'pending']);
        $this->actingAs($partial, 'admin')
            ->put(route('admin.orders.update', $order2), ['status' => 'rejected'])
            ->assertRedirect(route('admin.orders.show', $order2));
        $this->assertSame('rejected', $order2->fresh()->status);

        $this->assertSame(3, AdminActionHistory::where('id_admin', $partial->id_admin)->count());
    }

    public function test_read_only_admin_gets_403_on_order_update(): void
    {
        $readOnly = Admin::factory()->readOnly()->create();
        $order = Order::factory()->create(['type' => 'support', 'status' => 'pending']);

        $this->actingAs($readOnly, 'admin')
            ->get(route('admin.orders.show', $order))
            ->assertStatus(200)
            ->assertDontSee('Guardar atualização');

        $this->actingAs($readOnly, 'admin')
            ->put(route('admin.orders.update', $order), ['status' => 'approved'])
            ->assertStatus(403);
    }
}
