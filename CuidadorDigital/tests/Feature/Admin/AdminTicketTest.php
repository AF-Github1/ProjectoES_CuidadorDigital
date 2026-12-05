<?php

namespace Tests\Feature\Admin;

use App\Enums\RentalStatus;
use App\Models\Admin;
use App\Models\AdminActionHistory;
use App\Models\Category;
use App\Models\Client;
use App\Models\Equipment;
use App\Models\Order;
use App\Models\RentalRecord;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class AdminTicketTest extends TestCase
{
    use RefreshDatabase;

    public function test_claiming_order_hides_it_from_other_admins_by_default_and_full_admin_can_toggle_visibility(): void
    {
        $partialA = Admin::factory()->partial()->create(['name' => 'Gestor Alfa']);
        $partialB = Admin::factory()->partial()->create(['name' => 'Gestor Beta']);
        $fullAdmin = Admin::factory()->full()->create(['name' => 'Admin Total']);

        $order = Order::factory()->create([
            'type' => 'support',
            'status' => 'pending',
        ]);

        // Gestor Alfa claims the pending order
        $this->actingAs($partialA, 'admin')
            ->post(route('admin.tickets.orders.claim', $order))
            ->assertRedirect();

        $order->refresh();
        $this->assertSame($partialA->id_admin, $order->claimed_by_admin_id);
        $this->assertNotNull($order->claimed_at);

        // Gestor Alfa still sees it on dashboard and orders index
        $this->actingAs($partialA, 'admin')
            ->get(route('admin.dashboard'))
            ->assertStatus(200)
            ->assertViewHas('pendingOrders', fn ($orders) => $orders->contains('id', $order->id));

        // Gestor Beta does NOT see it (even if trying show_claimed=1)
        $this->actingAs($partialB, 'admin')
            ->get(route('admin.dashboard', ['show_claimed' => 1]))
            ->assertStatus(200)
            ->assertViewHas('pendingOrders', fn ($orders) => ! $orders->contains('id', $order->id));

        $this->actingAs($partialB, 'admin')
            ->get(route('admin.orders.index', ['status' => 'pending', 'show_claimed' => 1]))
            ->assertStatus(200)
            ->assertDontSee('#'.$order->id);

        // Full Admin does NOT see it by default
        $this->actingAs($fullAdmin, 'admin')
            ->get(route('admin.dashboard'))
            ->assertStatus(200)
            ->assertViewHas('pendingOrders', fn ($orders) => ! $orders->contains('id', $order->id))
            ->assertViewHas('hiddenClaimedCount', 1);

        // Full Admin DOES see it when toggling show_claimed=1
        $this->actingAs($fullAdmin, 'admin')
            ->get(route('admin.dashboard', ['show_claimed' => 1]))
            ->assertStatus(200)
            ->assertViewHas('pendingOrders', fn ($orders) => $orders->contains('id', $order->id));

        $this->actingAs($fullAdmin, 'admin')
            ->get(route('admin.orders.index', ['status' => 'pending', 'show_claimed' => 1]))
            ->assertStatus(200)
            ->assertSee('#'.$order->id);
    }

    public function test_expired_ticket_returns_to_waiting_list_after_7_days_and_command_clears_it(): void
    {
        $partialA = Admin::factory()->partial()->create();
        $partialB = Admin::factory()->partial()->create();

        $order = Order::factory()->create([
            'type' => 'support',
            'status' => 'pending',
            'claimed_by_admin_id' => $partialA->id_admin,
            'claimed_at' => now()->subDays(8),
        ]);

        $overdueRental = RentalRecord::factory()->create([
            'order_status' => RentalStatus::Active,
            'rental_date' => now()->subDays(20)->toDateString(),
            'max_return_date' => now()->subDays(10)->toDateString(),
            'claimed_by_admin_id' => $partialA->id_admin,
            'claimed_at' => now()->subDays(8),
        ]);

        // Even before scheduled command runs, expired claims reappear automatically in waiting list
        $this->actingAs($partialB, 'admin')
            ->get(route('admin.dashboard'))
            ->assertStatus(200)
            ->assertViewHas('pendingOrders', fn ($orders) => $orders->contains('id', $order->id))
            ->assertViewHas('overdueRentals', fn ($rentals) => $rentals->contains('id_record', $overdueRental->id_record));

        // Running scheduled command clears stale claim columns
        Artisan::call('tickets:release-expired');

        $order->refresh();
        $overdueRental->refresh();
        $this->assertNull($order->claimed_by_admin_id);
        $this->assertNull($order->claimed_at);
        $this->assertNull($overdueRental->claimed_by_admin_id);
        $this->assertNull($overdueRental->claimed_at);
    }

    public function test_admin_can_forcibly_resolve_pending_order_and_overdue_rental_with_audit_log(): void
    {
        $partial = Admin::factory()->partial()->create();

        $order = Order::factory()->create([
            'type' => 'support',
            'status' => 'pending',
        ]);

        $overdueRental = RentalRecord::factory()->create([
            'order_status' => RentalStatus::Active,
            'rental_date' => now()->subDays(10)->toDateString(),
            'max_return_date' => now()->subDays(2)->toDateString(),
        ]);

        // Claim & force resolve order
        $this->actingAs($partial, 'admin')
            ->post(route('admin.tickets.orders.claim', $order))
            ->assertRedirect();

        $this->actingAs($partial, 'admin')
            ->post(route('admin.tickets.orders.resolve', $order))
            ->assertRedirect();

        $order->refresh();
        $this->assertSame('completed', $order->status);
        $this->assertNull($order->claimed_by_admin_id);

        // Claim & force resolve overdue rental
        $this->actingAs($partial, 'admin')
            ->post(route('admin.tickets.rentals.claim', $overdueRental))
            ->assertRedirect();

        $this->actingAs($partial, 'admin')
            ->post(route('admin.tickets.rentals.resolve', $overdueRental))
            ->assertRedirect();

        $overdueRental->refresh();
        $this->assertSame(RentalStatus::Returned, $overdueRental->order_status);
        $this->assertNull($overdueRental->claimed_by_admin_id);

        $this->assertGreaterThanOrEqual(4, AdminActionHistory::where('id_admin', $partial->id_admin)->count());
    }

    public function test_read_only_admin_gets_403_on_ticket_actions(): void
    {
        $readOnly = Admin::factory()->readOnly()->create();
        $order = Order::factory()->create(['status' => 'pending']);
        $rental = RentalRecord::factory()->create([
            'order_status' => RentalStatus::Active,
            'rental_date' => now()->subDays(5)->toDateString(),
            'max_return_date' => now()->subDay()->toDateString(),
        ]);

        $this->actingAs($readOnly, 'admin')->post(route('admin.tickets.orders.claim', $order))->assertStatus(403);
        $this->actingAs($readOnly, 'admin')->post(route('admin.tickets.orders.release', $order))->assertStatus(403);
        $this->actingAs($readOnly, 'admin')->post(route('admin.tickets.orders.resolve', $order))->assertStatus(403);
        $this->actingAs($readOnly, 'admin')->post(route('admin.tickets.rentals.claim', $rental))->assertStatus(403);
        $this->actingAs($readOnly, 'admin')->post(route('admin.tickets.rentals.release', $rental))->assertStatus(403);
        $this->actingAs($readOnly, 'admin')->post(route('admin.tickets.rentals.resolve', $rental))->assertStatus(403);
    }

    public function test_dashboard_stats_and_orders_index_can_be_filtered_by_equipment_category(): void
    {
        $admin = Admin::factory()->full()->create();
        $client = Client::factory()->create();

        $catHeavy = Category::factory()->create(['name' => 'Escavadoras']);
        $catBatteries = Category::factory()->create(['name' => 'Baterias e Energia']);

        $heavyUnit = Equipment::factory()->create(['id_category' => $catHeavy->id_category]);
        $batteryUnit = Equipment::factory()->create(['id_category' => $catBatteries->id_category]);

        $heavyRental = RentalRecord::factory()->create([
            'id_user' => $client->id_user,
            'order_status' => RentalStatus::Active,
            'rental_date' => today()->toDateString(),
            'max_return_date' => today()->addDays(4)->toDateString(),
            'price' => 1200.00,
        ]);
        $heavyRental->equipment()->attach($heavyUnit->pin);

        $batteryRental = RentalRecord::factory()->create([
            'id_user' => $client->id_user,
            'order_status' => RentalStatus::Active,
            'rental_date' => today()->toDateString(),
            'max_return_date' => today()->addDays(2)->toDateString(),
            'price' => 60.00,
        ]);
        $batteryRental->equipment()->attach($batteryUnit->pin);

        $heavyOrder = Order::factory()->create([
            'user' => $client->id_user,
            'id_record' => $heavyRental->id_record,
            'type' => 'support',
            'status' => 'pending',
        ]);
        $batteryOrder = Order::factory()->create([
            'user' => $client->id_user,
            'id_record' => $batteryRental->id_record,
            'type' => 'support',
            'status' => 'pending',
        ]);

        // Dashboard filtered by Baterias e Energia shows only 1 unit and €60 revenue
        $this->actingAs($admin, 'admin')
            ->get(route('admin.dashboard', ['category' => $catBatteries->id_category]))
            ->assertStatus(200)
            ->assertViewHas('fleet', fn (array $fleet): bool => $fleet['total'] === 1)
            ->assertViewHas('revenue', fn (array $rev): bool => abs($rev['this_month'] - 60.0) < 0.01);

        // Orders index filtered by Escavadoras shows heavyOrder and excludes batteryOrder
        $this->actingAs($admin, 'admin')
            ->get(route('admin.orders.index', ['category' => $catHeavy->id_category]))
            ->assertStatus(200)
            ->assertSee('#'.$heavyOrder->id)
            ->assertDontSee('#'.$batteryOrder->id);
    }

    public function test_partial_admin_cannot_bypass_claim_lock_via_order_update_or_rental_return(): void
    {
        $partialA = Admin::factory()->partial()->create();
        $partialB = Admin::factory()->partial()->create();

        $order = Order::factory()->create([
            'type' => 'support',
            'status' => 'pending',
            'claimed_by_admin_id' => $partialA->id_admin,
            'claimed_at' => now(),
        ]);

        $overdueRental = RentalRecord::factory()->create([
            'order_status' => RentalStatus::Active,
            'rental_date' => today()->subDays(10)->toDateString(),
            'max_return_date' => today()->subDays(2)->toDateString(),
            'claimed_by_admin_id' => $partialA->id_admin,
            'claimed_at' => now(),
        ]);

        // Partial B cannot update order claimed by Partial A
        $this->actingAs($partialB, 'admin')
            ->put(route('admin.orders.update', $order), ['status' => 'completed'])
            ->assertRedirect(route('admin.orders.show', $order))
            ->assertSessionHas('error');
        $this->assertSame('pending', $order->fresh()->status);

        // Partial B cannot return overdue rental claimed by Partial A
        $this->actingAs($partialB, 'admin')
            ->post(route('admin.rentals.return', $overdueRental))
            ->assertRedirect(route('admin.rentals.show', $overdueRental))
            ->assertSessionHas('error');
        $this->assertSame(RentalStatus::Active, $overdueRental->fresh()->order_status);
    }
}
