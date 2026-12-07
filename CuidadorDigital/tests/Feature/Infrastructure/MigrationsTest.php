<?php

namespace Tests\Feature\Infrastructure;

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class MigrationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_cuidador_digital_tables_exist_after_migration(): void
    {
        $domainTables = [
            'users',
            'nuclei',
            'nucleus_members',
            'nucleus_configs',
            'invite_links',
            'channels',
            'medications',
            'medication_packages',
            'schedules',
            'medication_schedules',
            'dose_logs',
            'metric_configs',
            'metric_records',
            'locations',
            'location_records',
            'notifications',
        ];

        $frameworkTables = [
            'password_reset_tokens',
            'sessions',
            'cache',
            'cache_locks',
            'jobs',
            'personal_access_tokens',
        ];

        foreach (array_merge($domainTables, $frameworkTables) as $table) {
            $this->assertTrue(Schema::hasTable($table), "Expected table [{$table}] to exist.");
        }
    }

    public function test_key_columns_and_unique_constraints_are_enforced(): void
    {
        $this->assertTrue(Schema::hasColumns('users', [
            'id', 'name', 'email', 'phone', 'password', 'role', 'birth_date', 'conditions', 'remember_token',
        ]));
        $this->assertTrue(Schema::hasColumns('nuclei', [
            'id', 'name', 'patient_id', 'super_admin_id', 'device_api_token', 'device_status', 'last_device_heartbeat_at',
        ]));
        $this->assertTrue(Schema::hasColumns('dose_logs', [
            'id', 'nucleus_id', 'schedule_id', 'medication_id', 'scheduled_for', 'status',
            'consumed_dose', 'consumed_at', 'confirmed_by', 'reminder_count', 'last_reminded_at',
        ]));
        $this->assertTrue(Schema::hasColumns('notifications', [
            'id', 'nucleus_id', 'schedule_id', 'dose_log_id', 'metric_config_id',
            'event_type', 'severity', 'occurred_at', 'message', 'status',
            'resolved_at', 'resolved_by', 'external_delivery_failed',
        ]));

        $now = now();

        $userId = DB::table('users')->insertGetId([
            'name' => 'Utilizador Teste',
            'email' => 'admin@cuidadordigital.store',
            'password' => 'hashed-password',
            'role' => 'patient',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        // Duplicate email must fail
        $this->assertQueryException(function () use ($now): void {
            DB::table('users')->insert([
                'name' => 'Duplicado',
                'email' => 'admin@cuidadordigital.store',
                'password' => 'hashed-password',
                'role' => 'caregiver',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        });

        $nucleusId = DB::table('nuclei')->insertGetId([
            'name' => 'Núcleo de Teste',
            'patient_id' => $userId,
            'super_admin_id' => $userId,
            'device_api_token' => Str::random(64),
            'device_status' => 'online',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('nucleus_members')->insert([
            'nucleus_id' => $nucleusId,
            'user_id' => $userId,
            'permission' => 'full',
            'is_super_admin' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        // Duplicate [nucleus_id, user_id] must fail
        $this->assertQueryException(function () use ($nucleusId, $userId, $now): void {
            DB::table('nucleus_members')->insert([
                'nucleus_id' => $nucleusId,
                'user_id' => $userId,
                'permission' => 'basic',
                'is_super_admin' => false,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        });

        $token = Str::random(64);
        $code = 'ABC123DEF456';

        DB::table('invite_links')->insert([
            'nucleus_id' => $nucleusId,
            'created_by' => $userId,
            'token' => $token,
            'code' => $code,
            'permission' => 'edit',
            'expires_at' => $now->copy()->addDay(),
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        // Duplicate invite token must fail
        $this->assertQueryException(function () use ($nucleusId, $userId, $token, $now): void {
            DB::table('invite_links')->insert([
                'nucleus_id' => $nucleusId,
                'created_by' => $userId,
                'token' => $token,
                'code' => 'UNIQUECODE99',
                'permission' => 'basic',
                'expires_at' => $now->copy()->addDay(),
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        });

        // Duplicate invite code must fail
        $this->assertQueryException(function () use ($nucleusId, $userId, $code, $now): void {
            DB::table('invite_links')->insert([
                'nucleus_id' => $nucleusId,
                'created_by' => $userId,
                'token' => Str::random(64),
                'code' => $code,
                'permission' => 'basic',
                'expires_at' => $now->copy()->addDay(),
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        });

        $medicationId = DB::table('medications')->insertGetId([
            'nucleus_id' => $nucleusId,
            'name' => 'Metformina 500mg',
            'dosage_quantity' => 1.00,
            'unit_type' => 'comprimidos',
            'total_quantity' => 30.00,
            'min_quantity' => 5.00,
            'status' => 'normal',
            'added_date' => $now->toDateString(),
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $scheduleId = DB::table('schedules')->insertGetId([
            'nucleus_id' => $nucleusId,
            'label' => 'Manhã',
            'times_to_take' => json_encode(['08:30']),
            'week_days' => json_encode([0, 1, 2, 3, 4, 5, 6]),
            'start_date' => $now->toDateString(),
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $scheduledFor = $now->copy()->startOfMinute();

        DB::table('dose_logs')->insert([
            'nucleus_id' => $nucleusId,
            'schedule_id' => $scheduleId,
            'medication_id' => $medicationId,
            'scheduled_for' => $scheduledFor,
            'status' => 'pending',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        // Duplicate [schedule_id, medication_id, scheduled_for] must fail
        $this->assertQueryException(function () use ($nucleusId, $scheduleId, $medicationId, $scheduledFor, $now): void {
            DB::table('dose_logs')->insert([
                'nucleus_id' => $nucleusId,
                'schedule_id' => $scheduleId,
                'medication_id' => $medicationId,
                'scheduled_for' => $scheduledFor,
                'status' => 'pending',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        });
    }

    public function test_nucleus_deletion_cascades_cleanly_to_child_tables(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            DB::statement('PRAGMA foreign_keys = ON');
        }

        $now = now();

        $userId = DB::table('users')->insertGetId([
            'name' => 'Utente Cascade',
            'email' => 'cascade@cuidadordigital.store',
            'password' => 'hashed-password',
            'role' => 'patient',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $nucleusId = DB::table('nuclei')->insertGetId([
            'name' => 'Núcleo Cascade',
            'patient_id' => $userId,
            'super_admin_id' => $userId,
            'device_api_token' => Str::random(64),
            'device_status' => 'online',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('nucleus_configs')->insert([
            'nucleus_id' => $nucleusId,
            'notification_interval_minutes' => 10,
            'notification_retries' => 3,
            'device_timeout_minutes' => 30,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('nucleus_members')->insert([
            'nucleus_id' => $nucleusId,
            'user_id' => $userId,
            'permission' => 'full',
            'is_super_admin' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $medicationId = DB::table('medications')->insertGetId([
            'nucleus_id' => $nucleusId,
            'name' => 'Losartan 50mg',
            'dosage_quantity' => 1.00,
            'unit_type' => 'comprimidos',
            'total_quantity' => 28.00,
            'min_quantity' => 7.00,
            'status' => 'normal',
            'added_date' => $now->toDateString(),
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $scheduleId = DB::table('schedules')->insertGetId([
            'nucleus_id' => $nucleusId,
            'label' => 'Diário',
            'times_to_take' => json_encode(['09:00']),
            'week_days' => json_encode([0, 1, 2, 3, 4, 5, 6]),
            'start_date' => $now->toDateString(),
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('medication_schedules')->insert([
            'schedule_id' => $scheduleId,
            'medication_id' => $medicationId,
            'dose_quantity' => 1.00,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $doseLogId = DB::table('dose_logs')->insertGetId([
            'nucleus_id' => $nucleusId,
            'schedule_id' => $scheduleId,
            'medication_id' => $medicationId,
            'scheduled_for' => $now,
            'status' => 'pending',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('notifications')->insert([
            'nucleus_id' => $nucleusId,
            'schedule_id' => $scheduleId,
            'dose_log_id' => $doseLogId,
            'event_type' => 'dose_due',
            'severity' => 'info',
            'occurred_at' => $now,
            'message' => 'Hora de tomar Losartan 50mg.',
            'status' => 'unread',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('nuclei')->where('id', $nucleusId)->delete();

        $this->assertDatabaseCount('nuclei', 0);
        $this->assertDatabaseCount('nucleus_configs', 0);
        $this->assertDatabaseCount('nucleus_members', 0);
        $this->assertDatabaseCount('medications', 0);
        $this->assertDatabaseCount('schedules', 0);
        $this->assertDatabaseCount('medication_schedules', 0);
        $this->assertDatabaseCount('dose_logs', 0);
        $this->assertDatabaseCount('notifications', 0);
        $this->assertDatabaseCount('users', 1);
    }

    public function test_migrations_rollback_and_reapply_without_errors(): void
    {
        $this->assertSame(0, Artisan::call('migrate:rollback', ['--step' => 13]));
        $this->assertFalse(Schema::hasTable('medication_packages'));
        $this->assertFalse(Schema::hasTable('notifications'));
        $this->assertFalse(Schema::hasTable('users'));

        $this->assertSame(0, Artisan::call('migrate'));
        $this->assertTrue(Schema::hasTable('medication_packages'));
        $this->assertTrue(Schema::hasTable('notifications'));
        $this->assertTrue(Schema::hasTable('users'));
    }

    private function assertQueryException(callable $callback): void
    {
        try {
            $callback();
            $this->fail('Expected QueryException was not thrown.');
        } catch (QueryException) {
            $this->addToAssertionCount(1);
        }
    }
}
