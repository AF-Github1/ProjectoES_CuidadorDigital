<?php

namespace Tests\Feature\Admin;

use App\Enums\RentalStatus;
use App\Models\Admin;
use App\Models\AdminActionHistory;
use App\Models\Client;
use App\Models\Equipment;
use App\Models\RentalRecord;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminRentalTest extends TestCase
{
    use RefreshDatabase;

    public function test_rental_index_filters_work(): void
    {
        $admin = Admin::factory()->readOnly()->create();
        $clientA = Client::factory()->create(['name' => 'Cliente Filtro A']);
        $clientB = Client::factory()->create(['name' => 'Cliente Filtro B']);
        $unitA = Equipment::factory()->create();

        $overdueRental = RentalRecord::factory()->create([
            'id_user' => $clientA->id_user,
            'order_status' => RentalStatus::Active,
            'rental_date' => now()->subDays(10)->toDateString(),
            'max_return_date' => now()->subDays(2)->toDateString(),
        ]);
        $overdueRental->equipment()->attach($unitA->pin);

        $reservedRental = RentalRecord::factory()->create([
            'id_user' => $clientB->id_user,
            'order_status' => RentalStatus::Reserved,
            'rental_date' => now()->addDays(2)->toDateString(),
            'max_return_date' => now()->addDays(6)->toDateString(),
        ]);

        // Filter by overdue
        $this->actingAs($admin, 'admin')
            ->get(route('admin.rentals.index', ['overdue' => 1]))
            ->assertStatus(200)
            ->assertSee(route('admin.rentals.show', $overdueRental))
            ->assertDontSee(route('admin.rentals.show', $reservedRental));

        // Filter by status
        $this->actingAs($admin, 'admin')
            ->get(route('admin.rentals.index', ['status' => 'reserved']))
            ->assertSee(route('admin.rentals.show', $reservedRental))
            ->assertDontSee(route('admin.rentals.show', $overdueRental));

        // Filter by pin
        $this->actingAs($admin, 'admin')
            ->get(route('admin.rentals.index', ['pin' => $unitA->pin]))
            ->assertSee(route('admin.rentals.show', $overdueRental))
            ->assertDontSee(route('admin.rentals.show', $reservedRental));
    }

    public function test_partial_admin_can_deliver_and_return_and_both_are_logged(): void
    {
        $partial = Admin::factory()->partial()->create();
        $rental = RentalRecord::factory()->create([
            'order_status' => RentalStatus::Reserved,
            'rental_date' => now()->toDateString(),
            'max_return_date' => now()->addDays(4)->toDateString(),
        ]);

        // Deliver: reserved -> active
        $this->actingAs($partial, 'admin')
            ->post(route('admin.rentals.deliver', $rental))
            ->assertRedirect(route('admin.rentals.show', $rental))
            ->assertSessionHas('success');

        $rental->refresh();
        $this->assertSame(RentalStatus::Active, $rental->order_status);

        // Return: active -> returned
        $returnDate = today()->toDateString();
        $this->actingAs($partial, 'admin')
            ->post(route('admin.rentals.return', $rental), ['return_date' => $returnDate])
            ->assertRedirect(route('admin.rentals.show', $rental))
            ->assertSessionHas('success');

        $rental->refresh();
        $this->assertSame(RentalStatus::Returned, $rental->order_status);
        $this->assertSame($returnDate, $rental->return_date?->toDateString());

        $this->assertSame(2, AdminActionHistory::where('id_admin', $partial->id_admin)->count());
    }

    public function test_read_only_admin_gets_403_on_all_rental_mutations_and_sees_no_action_buttons(): void
    {
        $readOnly = Admin::factory()->readOnly()->create();
        $rental = RentalRecord::factory()->create(['order_status' => RentalStatus::Reserved]);

        $show = $this->actingAs($readOnly, 'admin')->get(route('admin.rentals.show', $rental));
        $show->assertStatus(200);
        $show->assertDontSee('Registar entrega');
        $show->assertDontSee('Forçar alteração');
        $show->assertDontSee('Cancelar aluguer');

        $this->actingAs($readOnly, 'admin')->post(route('admin.rentals.deliver', $rental))->assertStatus(403);
        $this->actingAs($readOnly, 'admin')->post(route('admin.rentals.return', $rental))->assertStatus(403);
        $this->actingAs($readOnly, 'admin')->post(route('admin.rentals.cancel', $rental))->assertStatus(403);
        $this->actingAs($readOnly, 'admin')->get(route('admin.rentals.edit', $rental))->assertStatus(403);
        $this->actingAs($readOnly, 'admin')->put(route('admin.rentals.update', $rental), [])->assertStatus(403);
    }

    public function test_full_admin_force_updates_ignoring_state_machine_and_logs_reason(): void
    {
        $full = Admin::factory()->full()->create();
        $partial = Admin::factory()->partial()->create();

        $rental = RentalRecord::factory()->create([
            'order_status' => RentalStatus::Returned,
            'rental_date' => '2026-10-01',
            'max_return_date' => '2026-10-05',
            'return_date' => '2026-10-05',
            'price' => 300.00,
        ]);

        // Partial gets 403 on force-update
        $this->actingAs($partial, 'admin')
            ->get(route('admin.rentals.edit', $rental))
            ->assertStatus(403);
        $this->actingAs($partial, 'admin')
            ->put(route('admin.rentals.update', $rental), [
                'rental_date' => '2026-10-01',
                'max_return_date' => '2026-10-08',
                'price' => 420.00,
                'order_status' => 'reserved',
                'reason' => 'Tentativa parcial',
            ])
            ->assertStatus(403);

        // Missing reason fails validation
        $this->actingAs($full, 'admin')
            ->from(route('admin.rentals.edit', $rental))
            ->put(route('admin.rentals.update', $rental), [
                'rental_date' => '2026-10-01',
                'max_return_date' => '2026-10-08',
                'return_date' => null,
                'price' => 420.00,
                'order_status' => 'reserved',
                'reason' => '',
            ])
            ->assertRedirect(route('admin.rentals.edit', $rental))
            ->assertSessionHasErrors('reason');

        // Valid force-update moves returned -> reserved and logs reason
        $this->actingAs($full, 'admin')
            ->put(route('admin.rentals.update', $rental), [
                'rental_date' => '2026-10-01',
                'max_return_date' => '2026-10-08',
                'return_date' => null,
                'price' => 420.00,
                'order_status' => 'reserved',
                'description' => 'Reabertura administrativa',
                'reason' => 'Correção de faturação acordada com cliente',
            ])
            ->assertRedirect(route('admin.rentals.show', $rental))
            ->assertSessionHas('success');

        $rental->refresh();
        $this->assertSame(RentalStatus::Reserved, $rental->order_status);
        $this->assertEqualsWithDelta(420.00, (float) $rental->price, 0.01);
        $this->assertNull($rental->return_date);

        $log = AdminActionHistory::where('id_admin', $full->id_admin)->latest('id_action')->first();
        $this->assertNotNull($log);
        $this->assertStringContainsString('Correção de faturação acordada com cliente', $log->description);
    }

    public function test_full_admin_cancel_is_logged(): void
    {
        $full = Admin::factory()->full()->create();
        $rental = RentalRecord::factory()->create(['order_status' => RentalStatus::Reserved]);

        $this->actingAs($full, 'admin')
            ->post(route('admin.rentals.cancel', $rental))
            ->assertRedirect(route('admin.rentals.show', $rental))
            ->assertSessionHas('success');

        $rental->refresh();
        $this->assertSame(RentalStatus::Cancelled, $rental->order_status);
        $this->assertDatabaseHas('admin_action_history', ['id_admin' => $full->id_admin]);
    }
}
