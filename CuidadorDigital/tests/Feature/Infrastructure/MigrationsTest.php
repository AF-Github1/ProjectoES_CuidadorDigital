<?php

namespace Tests\Feature\Infrastructure;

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
}
