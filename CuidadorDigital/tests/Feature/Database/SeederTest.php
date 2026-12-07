<?php

namespace Tests\Feature\Database;

use App\Enums\DoseStatus;
use App\Enums\MedicationStatus;
use App\Enums\NucleusPermission;
use App\Enums\UserRole;
use App\Models\Nucleus;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_creates_demo_nucleus_users_and_clinical_data(): void
    {
        $this->seed(DatabaseSeeder::class);

        $patient = User::where('email', 'admin@cuidadordigital.store')->firstOrFail();
        $caregiverBasic = User::where('email', 'caregiverBasic@cuidadordigital.store')->firstOrFail();
        $caregiverFull = User::where('email', 'caregiverFull@cuidadordigital.store')->firstOrFail();
        $caregiverEdit = User::where('email', 'caregiverEdit@cuidadordigital.store')->firstOrFail();

        $this->assertSame(UserRole::Patient, $patient->role);
        $this->assertSame(UserRole::Caregiver, $caregiverBasic->role);
        $this->assertSame(UserRole::Caregiver, $caregiverFull->role);
        $this->assertSame(UserRole::Caregiver, $caregiverEdit->role);

        $nucleus = Nucleus::where('name', 'Núcleo de Teste')->firstOrFail();
        $this->assertSame($patient->id, $nucleus->patient_id);
        $this->assertSame($patient->id, $nucleus->super_admin_id);

        $this->assertTrue($patient->isSuperAdminOf($nucleus));
        $this->assertSame(NucleusPermission::Full, $patient->permissionIn($nucleus));
        $this->assertSame(NucleusPermission::Basic, $caregiverBasic->permissionIn($nucleus));
        $this->assertSame(NucleusPermission::Full, $caregiverFull->permissionIn($nucleus));
        $this->assertFalse($caregiverFull->isSuperAdminOf($nucleus));
        $this->assertSame(NucleusPermission::Edit, $caregiverEdit->permissionIn($nucleus));

        $this->assertNotNull($nucleus->config);
        $this->assertSame(10, $nucleus->config->notification_interval_minutes);
        $this->assertSame(3, $nucleus->config->notification_retries);
        $this->assertSame(30, $nucleus->config->device_timeout_minutes);

        $this->assertCount(3, $nucleus->medications);
        $this->assertSame(
            MedicationStatus::LowStock,
            $nucleus->medications()->where('name', 'Brufen 400 mg')->firstOrFail()->status
        );

        $this->assertCount(3, $nucleus->schedules);
        $this->assertSame(18, $nucleus->doseLogs()->where('status', DoseStatus::Confirmed)->count());
        $this->assertSame(3, $nucleus->doseLogs()->where('status', DoseStatus::Missed)->count());
        $this->assertSame(3, $nucleus->doseLogs()->where('status', DoseStatus::Pending)->count());

        $this->assertCount(2, $nucleus->metricConfigs);
        $this->assertCount(14, $nucleus->metricRecords);
        $this->assertCount(1, $nucleus->locationRecords);
        $this->assertCount(1, $nucleus->channels);
        $this->assertCount(3, $nucleus->notifications);

        // Verify idempotency when re-seeding
        $this->seed(DatabaseSeeder::class);
        $this->assertSame(4, User::count());
        $this->assertSame(1, Nucleus::count());

        // Verify mixed-case login succeeds on SQLite for all seeded caregivers and lands on the Nuclei List Hub
        foreach ([
            'caregiverBasic@cuidadordigital.store',
            'caregiverFull@cuidadordigital.store',
            'caregiverEdit@cuidadordigital.store',
        ] as $email) {
            $this->post('/login', ['email' => $email, 'password' => 'password'])
                ->assertRedirect(route('nuclei.index'));
            $this->post('/logout');
        }
    }
}
