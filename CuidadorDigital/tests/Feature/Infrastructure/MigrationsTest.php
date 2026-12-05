<?php

namespace Tests\Feature\Infrastructure;

use App\Models\Admin;
use App\Models\AdminActionHistory;
use App\Models\Equipment;
use App\Models\EquipmentOrder;
use App\Models\RentalRecord;
use App\Models\StatusRecord;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MigrationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_phase_1_and_infrastructure_tables_exist(): void
    {
        $expectedTables = [
            'technician',
            'category',
            'location',
            'specification',
            'equipment',
            'status_record',
            'client',
            'rental_record',
            'equipment_order',
            'order',
            'admin',
            'admin_action_history',
            'sessions',
            'cache',
            'jobs',
            'order_technician',
            'payment',
        ];

        foreach ($expectedTables as $table) {
            $this->assertTrue(
                Schema::hasTable($table),
                "Expected database table [{$table}] does not exist."
            );
        }
    }

    public function test_schema_evolution_columns_exist(): void
    {
        $expectedColumns = [
            'client' => ['remember_token'],
            'admin' => ['remember_token'],
            'technician' => ['name', 'phone'],
            'location' => ['id_technician', 'id_user'],
            'rental_record' => ['id_location', 'created_at', 'updated_at'],
            'order' => [
                'type',
                'support_type',
                'status',
                'description',
                'requested_return_date',
                'technicians_requested',
                'created_at',
                'updated_at',
            ],
            'order_technician' => ['id_order', 'id_technician'],
            'payment' => [
                'id_payment',
                'id_record',
                'id_order',
                'amount',
                'method',
                'card_holder',
                'card_last4',
                'paid_at',
                'created_at',
                'updated_at',
            ],
            'equipment' => ['deleted_at'],
            'admin_action_history' => ['action_date'],
        ];

        foreach ($expectedColumns as $table => $columns) {
            $this->assertTrue(
                Schema::hasColumns($table, $columns),
                'Expected columns ['.implode(', ', $columns)."] missing from [{$table}]."
            );
        }
    }

    public function test_location_can_be_inserted_without_technician(): void
    {
        DB::table('location')->insert([
            'address' => 'Rua da Pranchinha, 12, Ponta Delgada',
            'name' => 'Armazém Central',
            'type' => 'warehouse',
            'postal_code' => '9500-331',
            'latitude' => 37.7412488,
            'longitude' => -25.6755944,
            'id_technician' => null,
            'id_user' => null,
        ]);

        $this->assertDatabaseHas('location', [
            'name' => 'Armazém Central',
            'type' => 'warehouse',
            'id_technician' => null,
        ]);
    }

    public function test_database_restricts_hard_deleting_equipment_with_usage_or_status_history(): void
    {
        Schema::enableForeignKeyConstraints();

        $unitWithRental = Equipment::factory()->create();
        $rental = RentalRecord::factory()->create();
        $rental->equipment()->attach($unitWithRental->pin);

        $rentalBlocked = false;
        try {
            DB::table('equipment')->where('pin', $unitWithRental->pin)->delete();
        } catch (QueryException) {
            $rentalBlocked = true;
        }
        $this->assertTrue($rentalBlocked, 'Hard-deleting equipment referenced by equipment_order should be restricted.');
        $this->assertDatabaseHas('equipment_order', ['pin' => $unitWithRental->pin, 'id_record' => $rental->id_record]);

        $unitWithStatus = Equipment::factory()->create();
        $status = StatusRecord::factory()->create(['pin' => $unitWithStatus->pin]);

        $statusBlocked = false;
        try {
            DB::table('equipment')->where('pin', $unitWithStatus->pin)->delete();
        } catch (QueryException) {
            $statusBlocked = true;
        }
        $this->assertTrue($statusBlocked, 'Hard-deleting equipment referenced by status_record should be restricted.');
        $this->assertDatabaseHas('status_record', ['id_status_record' => $status->id_status_record]);
    }

    public function test_database_restricts_deleting_category_with_soft_deleted_equipment(): void
    {
        Schema::enableForeignKeyConstraints();

        $unit = Equipment::factory()->create();
        $categoryId = $unit->id_category;
        $unit->delete();

        $blocked = false;
        try {
            DB::table('category')->where('id_category', $categoryId)->delete();
        } catch (QueryException) {
            $blocked = true;
        }

        $this->assertTrue($blocked, 'Deleting a category referenced by soft-deleted equipment should be restricted.');
        $this->assertDatabaseHas('equipment', ['pin' => $unit->pin]);
    }

    public function test_equipment_order_prevents_duplicate_equipment_on_same_rental(): void
    {
        $unit = Equipment::factory()->create();
        $rental = RentalRecord::factory()->create();
        $rental->equipment()->attach($unit->pin);

        $duplicateBlocked = false;
        try {
            DB::table('equipment_order')->insert([
                'pin' => $unit->pin,
                'id_record' => $rental->id_record,
            ]);
        } catch (QueryException) {
            $duplicateBlocked = true;
        }

        $this->assertTrue($duplicateBlocked, 'Attaching the same equipment PIN twice to one rental should be blocked.');

        // EquipmentOrder::equipment() resolves soft-deleted units as well
        $orderRow = EquipmentOrder::where('id_record', $rental->id_record)->firstOrFail();
        $unit->delete();
        $this->assertNotNull($orderRow->fresh()->equipment);
        $this->assertSame($unit->pin, $orderRow->fresh()->equipment->pin);
    }

    public function test_deleting_admin_preserves_audit_history_with_null_admin_id(): void
    {
        Schema::enableForeignKeyConstraints();

        $admin = Admin::factory()->partial()->create();
        $entry = AdminActionHistory::create([
            'id_admin' => $admin->id_admin,
            'description' => str_repeat('A', 600),
            'action_date' => now(),
        ]);

        $admin->delete();

        $entry->refresh();
        $this->assertNull($entry->id_admin);
        $this->assertSame(600, strlen($entry->description));
    }
}
