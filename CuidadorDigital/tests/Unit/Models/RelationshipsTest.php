<?php

namespace Tests\Unit\Models;

use App\Enums\AdminPermission;
use App\Enums\RentalStatus;
use App\Models\Admin;
use App\Models\AdminActionHistory;
use App\Models\Category;
use App\Models\Client;
use App\Models\Equipment;
use App\Models\EquipmentOrder;
use App\Models\Location;
use App\Models\Order;
use App\Models\Payment;
use App\Models\RentalRecord;
use App\Models\Specification;
use App\Models\StatusRecord;
use App\Models\Technician;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RelationshipsTest extends TestCase
{
    use RefreshDatabase;

    public function test_technician_relationships_and_available_scope(): void
    {
        $available = Technician::factory()->create();
        $unavailable = Technician::factory()->unavailable()->create();
        $base = Location::factory()->technicianBase($available)->create();
        $order = Order::factory()->support()->create(['technician' => $available->id_technician]);
        $order->technicians()->attach([$available->id_technician]);

        $this->assertEquals($base->id_location, $available->baseLocation->id_location);
        $this->assertTrue($available->orders->contains('id', $order->id));
        $this->assertTrue(Technician::available()->pluck('id_technician')->contains($available->id_technician));
        $this->assertFalse(Technician::available()->pluck('id_technician')->contains($unavailable->id_technician));
    }

    public function test_category_has_many_equipment(): void
    {
        $category = Category::factory()->create();
        $equipment = Equipment::factory()->create(['id_category' => $category->id_category]);

        $this->assertTrue($category->equipment->contains('pin', $equipment->pin));
    }

    public function test_location_relationships_and_scopes(): void
    {
        $technician = Technician::factory()->create();
        $client = Client::factory()->create();

        $warehouse = Location::factory()->warehouse()->create();
        $worksite = Location::factory()->worksite($client)->create();
        $techBase = Location::factory()->technicianBase($technician)->create();
        $equipment = Equipment::factory()->create(['id_location' => $warehouse->id_location]);

        $this->assertEquals($technician->id_technician, $techBase->technician->id_technician);
        $this->assertEquals($client->id_user, $worksite->owner->id_user);
        $this->assertTrue($warehouse->equipment->contains('pin', $equipment->pin));
        $this->assertTrue(Location::warehouses()->pluck('id_location')->contains($warehouse->id_location));
        $this->assertFalse(Location::warehouses()->pluck('id_location')->contains($worksite->id_location));
        $this->assertTrue(Location::worksites()->pluck('id_location')->contains($worksite->id_location));
        $this->assertFalse(Location::worksites()->pluck('id_location')->contains($warehouse->id_location));
    }

    public function test_specification_has_many_equipment(): void
    {
        $spec = Specification::factory()->create();
        $equipment = Equipment::factory()->create(['cat_code' => $spec->cat_code]);

        $this->assertTrue($spec->equipment->contains('pin', $equipment->pin));
    }

    public function test_equipment_relationships_and_accessors(): void
    {
        $spec = Specification::factory()->create([
            'name' => 'PC-210',
            'brand' => 'Komatsu',
            'time_price' => 350.50,
        ]);
        $category = Category::factory()->create();
        $warehouse = Location::factory()->warehouse()->create();

        $equipment = Equipment::factory()->create([
            'cat_code' => $spec->cat_code,
            'id_category' => $category->id_category,
            'id_location' => $warehouse->id_location,
        ]);

        $status = StatusRecord::factory()->open()->create(['pin' => $equipment->pin]);
        $rental = RentalRecord::factory()->create();
        $rental->equipment()->attach([$equipment->pin]);

        $this->assertEquals($spec->cat_code, $equipment->specification->cat_code);
        $this->assertEquals($warehouse->id_location, $equipment->location->id_location);
        $this->assertEquals($category->id_category, $equipment->category->id_category);
        $this->assertTrue($equipment->statusRecords->contains('id_status_record', $status->id_status_record));
        $this->assertTrue($equipment->rentals->contains('id_record', $rental->id_record));
        $this->assertSame('PC-210 Komatsu', $equipment->name);
        $this->assertSame(350.5, $equipment->daily_price);
    }

    public function test_status_record_relationship_and_active_between_scope(): void
    {
        $equipment = Equipment::factory()->create();

        $overlapping = StatusRecord::factory()->create([
            'pin' => $equipment->pin,
            'start_date' => '2026-06-10 08:00:00',
            'end_date' => '2026-06-15 18:00:00',
        ]);

        $open = StatusRecord::factory()->create([
            'pin' => $equipment->pin,
            'start_date' => '2026-06-01 08:00:00',
            'end_date' => null,
        ]);

        $outside = StatusRecord::factory()->create([
            'pin' => $equipment->pin,
            'start_date' => '2026-05-01 08:00:00',
            'end_date' => '2026-05-05 18:00:00',
        ]);

        $this->assertEquals($equipment->pin, $overlapping->equipment->pin);

        $ids = StatusRecord::activeBetween('2026-06-12', '2026-06-20')->pluck('id_status_record');
        $this->assertTrue($ids->contains($overlapping->id_status_record));
        $this->assertTrue($ids->contains($open->id_status_record));
        $this->assertFalse($ids->contains($outside->id_status_record));
    }

    public function test_client_relationships_including_payments_through_rentals(): void
    {
        $client = Client::factory()->create();
        $worksite = Location::factory()->worksite($client)->create();
        $rental = RentalRecord::factory()->create([
            'id_user' => $client->id_user,
            'id_location' => $worksite->id_location,
        ]);
        $order = Order::factory()->support()->create([
            'user' => $client->id_user,
            'id_record' => $rental->id_record,
        ]);
        $payment = Payment::factory()->create([
            'id_record' => $rental->id_record,
            'amount' => 450.00,
        ]);

        $this->assertTrue($client->rentals->contains('id_record', $rental->id_record));
        $this->assertTrue($client->orders->contains('id', $order->id));
        $this->assertTrue($client->worksites->contains('id_location', $worksite->id_location));
        $this->assertTrue($client->payments->contains('id_payment', $payment->id_payment));
    }

    public function test_rental_record_relationships_and_days_helper(): void
    {
        $client = Client::factory()->create();
        $worksite = Location::factory()->worksite($client)->create();
        $rental = RentalRecord::factory()->create([
            'id_user' => $client->id_user,
            'id_location' => $worksite->id_location,
            'rental_date' => '2026-07-01',
            'max_return_date' => '2026-07-05',
        ]);
        $equipment = Equipment::factory()->create();
        $rental->equipment()->attach([$equipment->pin]);
        $order = Order::factory()->support()->create([
            'user' => $client->id_user,
            'id_record' => $rental->id_record,
        ]);
        $payment = Payment::factory()->create(['id_record' => $rental->id_record]);

        $this->assertEquals($client->id_user, $rental->client->id_user);
        $this->assertEquals($worksite->id_location, $rental->destination->id_location);
        $this->assertTrue($rental->equipment->contains('pin', $equipment->pin));
        $this->assertTrue($rental->orders->contains('id', $order->id));
        $this->assertTrue($rental->payments->contains('id_payment', $payment->id_payment));
        $this->assertSame(5, $rental->days());
    }

    public function test_equipment_order_relationships(): void
    {
        $equipment = Equipment::factory()->create();
        $rental = RentalRecord::factory()->create();
        $pivot = EquipmentOrder::factory()->create([
            'pin' => $equipment->pin,
            'id_record' => $rental->id_record,
        ]);

        $this->assertEquals($equipment->pin, $pivot->equipment->pin);
        $this->assertEquals($rental->id_record, $pivot->rental->id_record);
    }

    public function test_order_relationships_and_scopes(): void
    {
        $client = Client::factory()->create();
        $rental = RentalRecord::factory()->create(['id_user' => $client->id_user]);
        $lead = Technician::factory()->create();
        $helper = Technician::factory()->create();

        $support = Order::factory()->support()->create([
            'user' => $client->id_user,
            'technician' => $lead->id_technician,
            'id_record' => $rental->id_record,
        ]);
        $support->technicians()->attach([$lead->id_technician, $helper->id_technician]);

        $extension = Order::factory()->extension()->create([
            'user' => $client->id_user,
            'id_record' => $rental->id_record,
        ]);

        $this->assertEquals($client->id_user, $support->client->id_user);
        $this->assertEquals($lead->id_technician, $support->leadTechnician->id_technician);
        $this->assertCount(2, $support->technicians);
        $this->assertEquals($rental->id_record, $support->rental->id_record);

        $this->assertTrue(Order::support()->pluck('id')->contains($support->id));
        $this->assertFalse(Order::support()->pluck('id')->contains($extension->id));
        $this->assertTrue(Order::extension()->pluck('id')->contains($extension->id));
        $this->assertFalse(Order::extension()->pluck('id')->contains($support->id));
    }

    public function test_payment_relationships(): void
    {
        $rental = RentalRecord::factory()->create();
        $order = Order::factory()->extension()->create([
            'user' => $rental->id_user,
            'id_record' => $rental->id_record,
        ]);
        $payment = Payment::factory()->create([
            'id_record' => $rental->id_record,
            'id_order' => $order->id,
        ]);

        $this->assertEquals($rental->id_record, $payment->rental->id_record);
        $this->assertEquals($order->id, $payment->order->id);
    }

    public function test_admin_relationships_and_permission_helpers(): void
    {
        $full = Admin::factory()->full()->create();
        $partial = Admin::factory()->partial()->create();
        $readOnly = Admin::factory()->readOnly()->create();

        $action = AdminActionHistory::factory()->create(['id_admin' => $full->id_admin]);

        $this->assertTrue($full->actions->contains('id_action', $action->id_action));
        $this->assertEquals($full->id_admin, $action->admin->id_admin);

        $this->assertSame(AdminPermission::Full, $full->permission);
        $this->assertTrue($full->isFull());
        $this->assertFalse($full->isPartial());
        $this->assertFalse($full->isReadOnly());

        $this->assertTrue($partial->isPartial());
        $this->assertTrue($readOnly->isReadOnly());
    }

    public function test_rental_record_blocking_scope_excludes_non_blocking_statuses(): void
    {
        $pending = RentalRecord::factory()->pendingPayment()->create();
        $reserved = RentalRecord::factory()->reserved()->create();
        $active = RentalRecord::factory()->active()->create();
        $returned = RentalRecord::factory()->returned()->create();
        $cancelled = RentalRecord::factory()->cancelled()->create();

        $blockingIds = RentalRecord::blocking()->pluck('id_record');

        $this->assertTrue($blockingIds->contains($reserved->id_record));
        $this->assertTrue($blockingIds->contains($active->id_record));
        $this->assertFalse($blockingIds->contains($pending->id_record));
        $this->assertFalse($blockingIds->contains($returned->id_record));
        $this->assertFalse($blockingIds->contains($cancelled->id_record));
        $this->assertSame(RentalStatus::Reserved, $reserved->order_status);
    }

    public function test_rental_record_overlapping_scope_handles_inside_outside_and_touching_ranges(): void
    {
        // Target window: 2026-08-10 .. 2026-08-20
        $inside = RentalRecord::factory()->create([
            'rental_date' => '2026-08-12',
            'max_return_date' => '2026-08-15',
        ]);
        $enclosing = RentalRecord::factory()->create([
            'rental_date' => '2026-08-05',
            'max_return_date' => '2026-08-25',
        ]);
        $touchingStart = RentalRecord::factory()->create([
            'rental_date' => '2026-08-05',
            'max_return_date' => '2026-08-10',
        ]);
        $touchingEnd = RentalRecord::factory()->create([
            'rental_date' => '2026-08-20',
            'max_return_date' => '2026-08-25',
        ]);
        $beforeOutside = RentalRecord::factory()->create([
            'rental_date' => '2026-08-01',
            'max_return_date' => '2026-08-09',
        ]);
        $afterOutside = RentalRecord::factory()->create([
            'rental_date' => '2026-08-21',
            'max_return_date' => '2026-08-28',
        ]);

        $ids = RentalRecord::overlapping('2026-08-10', '2026-08-20')->pluck('id_record');

        $this->assertTrue($ids->contains($inside->id_record));
        $this->assertTrue($ids->contains($enclosing->id_record));
        $this->assertTrue($ids->contains($touchingStart->id_record));
        $this->assertTrue($ids->contains($touchingEnd->id_record));
        $this->assertFalse($ids->contains($beforeOutside->id_record));
        $this->assertFalse($ids->contains($afterOutside->id_record));
    }
}
