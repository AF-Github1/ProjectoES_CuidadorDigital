<?php

namespace Tests\Feature\Database;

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
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class FactoriesTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_factory_and_state_creates_a_valid_row(): void
    {
        $tech = Technician::factory()->create();
        $techUnavailable = Technician::factory()->unavailable()->create();
        $this->assertDatabaseHas('technician', ['id_technician' => $tech->id_technician, 'status' => 1]);
        $this->assertDatabaseHas('technician', ['id_technician' => $techUnavailable->id_technician, 'status' => 0]);

        $category = Category::factory()->create();
        $this->assertDatabaseHas('category', ['id_category' => $category->id_category]);

        $warehouse = Location::factory()->warehouse()->create();
        $worksite = Location::factory()->worksite()->create();
        $techBase = Location::factory()->technicianBase()->create();
        $this->assertDatabaseHas('location', ['id_location' => $warehouse->id_location, 'type' => 'warehouse']);
        $this->assertDatabaseHas('location', ['id_location' => $worksite->id_location, 'type' => 'worksite']);
        $this->assertDatabaseHas('location', ['id_location' => $techBase->id_location, 'type' => 'technician']);

        $spec = Specification::factory()->create();
        $this->assertDatabaseHas('specification', ['cat_code' => $spec->cat_code]);

        $equipment = Equipment::factory()->create();
        $this->assertDatabaseHas('equipment', ['pin' => $equipment->pin]);

        $openStatus = StatusRecord::factory()->open()->create();
        $closedStatus = StatusRecord::factory()->closed()->create();
        $this->assertDatabaseHas('status_record', ['id_status_record' => $openStatus->id_status_record, 'end_date' => null]);
        $this->assertNotNull($closedStatus->end_date);

        $client = Client::factory()->create();
        $this->assertDatabaseHas('client', ['id_user' => $client->id_user]);
        $this->assertTrue(Hash::check('password', $client->password));

        $adminFull = Admin::factory()->full()->create();
        $adminPartial = Admin::factory()->partial()->create();
        $adminReadOnly = Admin::factory()->readOnly()->create();
        $this->assertDatabaseHas('admin', ['id_admin' => $adminFull->id_admin, 'permission' => AdminPermission::Full->value]);
        $this->assertDatabaseHas('admin', ['id_admin' => $adminPartial->id_admin, 'permission' => AdminPermission::Partial->value]);
        $this->assertDatabaseHas('admin', ['id_admin' => $adminReadOnly->id_admin, 'permission' => AdminPermission::ReadOnly->value]);
        $this->assertTrue(Hash::check('password', $adminFull->password));

        $pending = RentalRecord::factory()->pendingPayment()->create();
        $reserved = RentalRecord::factory()->reserved()->create();
        $active = RentalRecord::factory()->active()->create();
        $cancelled = RentalRecord::factory()->cancelled()->create();
        $this->assertDatabaseHas('rental_record', ['id_record' => $pending->id_record, 'order_status' => RentalStatus::PendingPayment->value]);
        $this->assertDatabaseHas('rental_record', ['id_record' => $reserved->id_record, 'order_status' => RentalStatus::Reserved->value]);
        $this->assertDatabaseHas('rental_record', ['id_record' => $active->id_record, 'order_status' => RentalStatus::Active->value]);
        $this->assertDatabaseHas('rental_record', ['id_record' => $cancelled->id_record, 'order_status' => RentalStatus::Cancelled->value]);

        $equipmentOrder = EquipmentOrder::factory()->create();
        $this->assertDatabaseHas('equipment_order', ['id_order' => $equipmentOrder->id_order]);

        $supportOrder = Order::factory()->support()->create();
        $extensionOrder = Order::factory()->extension()->create();
        $this->assertDatabaseHas('order', ['id' => $supportOrder->id, 'type' => 'support', 'price' => 0]);
        $this->assertDatabaseHas('order', ['id' => $extensionOrder->id, 'type' => 'extension']);
        $this->assertNotNull($extensionOrder->requested_return_date);

        $payment = Payment::factory()->create();
        $this->assertDatabaseHas('payment', ['id_payment' => $payment->id_payment, 'card_last4' => '4242']);

        $history = AdminActionHistory::factory()->create();
        $this->assertDatabaseHas('admin_action_history', ['id_action' => $history->id_action]);
    }

    public function test_rental_record_returned_and_overdue_states_and_with_equipment(): void
    {
        $returned = RentalRecord::factory()->returned()->create();
        $this->assertSame(RentalStatus::Returned, $returned->order_status);
        $this->assertNotNull($returned->return_date);

        $overdue = RentalRecord::factory()->overdue()->create();
        $this->assertSame(RentalStatus::Active, $overdue->order_status);
        $this->assertTrue($overdue->max_return_date->lessThan(now()->startOfDay()));

        $withItems = RentalRecord::factory()->reserved()->withEquipment(2)->create();
        $withItems->load('equipment.specification');
        $this->assertCount(2, $withItems->equipment);

        $expectedPrice = round(
            $withItems->days() * $withItems->equipment->sum(fn (Equipment $item): float => (float) $item->specification->time_price),
            2
        );
        $this->assertEquals($expectedPrice, (float) $withItems->price);
    }
}
