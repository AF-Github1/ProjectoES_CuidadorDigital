<?php

namespace Database\Seeders;

use App\Enums\ChannelType;
use App\Enums\DeviceStatus;
use App\Enums\DoseStatus;
use App\Enums\MedicationPackageStatus;
use App\Enums\MedicationStatus;
use App\Enums\NotificationSeverity;
use App\Enums\NotificationStatus;
use App\Enums\NotificationType;
use App\Enums\NucleusPermission;
use App\Enums\UserRole;
use App\Models\Channel;
use App\Models\DoseLog;
use App\Models\Location;
use App\Models\LocationRecord;
use App\Models\Medication;
use App\Models\MedicationPackage;
use App\Models\MetricConfig;
use App\Models\MetricRecord;
use App\Models\Nucleus;
use App\Models\NucleusConfig;
use App\Models\NucleusMember;
use App\Models\NucleusNotification;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $password = Hash::make('password');

        // Restore canonical camelCase demo caregiver emails if previously lowercased.
        foreach ([
            'caregiverbasic@cuidadordigital.store' => 'caregiverBasic@cuidadordigital.store',
            'caregiverfull@cuidadordigital.store' => 'caregiverFull@cuidadordigital.store',
            'caregiveredit@cuidadordigital.store' => 'caregiverEdit@cuidadordigital.store',
        ] as $lowerEmail => $camelEmail) {
            User::where('email', $lowerEmail)->update(['email' => $camelEmail]);
        }

        $patient = User::firstOrCreate(
            ['email' => 'admin@cuidadordigital.store'],
            [
                'name' => 'Teresa Vieira',
                'phone' => '+351 961 874 360',
                'password' => $password,
                'role' => UserRole::Patient,
                'birth_date' => '1952-04-14',
                'conditions' => 'Hipertensão ligeira e osteoartrose',
            ],
        );

        $caregiverBasic = User::firstOrCreate(
            ['email' => 'caregiverBasic@cuidadordigital.store'],
            [
                'name' => 'Maria Costa',
                'phone' => '+351 912 345 678',
                'password' => $password,
                'role' => UserRole::Caregiver,
                'birth_date' => '1980-08-22',
            ],
        );

        $caregiverFull = User::firstOrCreate(
            ['email' => 'caregiverFull@cuidadordigital.store'],
            [
                'name' => 'João Pereira',
                'phone' => '+351 913 456 789',
                'password' => $password,
                'role' => UserRole::Caregiver,
                'birth_date' => '1978-11-05',
            ],
        );

        $caregiverEdit = User::firstOrCreate(
            ['email' => 'caregiverEdit@cuidadordigital.store'],
            [
                'name' => 'Ana Silva',
                'phone' => '+351 914 567 890',
                'password' => $password,
                'role' => UserRole::Caregiver,
                'birth_date' => '1985-02-19',
            ],
        );

        $nucleus = Nucleus::firstOrCreate(
            ['name' => 'Núcleo de Teste', 'patient_id' => $patient->id],
            [
                'super_admin_id' => $patient->id,
                'device_status' => DeviceStatus::Online,
                'last_device_heartbeat_at' => now(),
            ],
        );

        NucleusConfig::firstOrCreate(
            ['nucleus_id' => $nucleus->id],
            [
                'notification_interval_minutes' => 10,
                'notification_retries' => 3,
                'device_timeout_minutes' => 30,
            ],
        );

        NucleusMember::updateOrCreate(
            ['nucleus_id' => $nucleus->id, 'user_id' => $patient->id],
            ['permission' => NucleusPermission::Full, 'is_super_admin' => true],
        );

        NucleusMember::updateOrCreate(
            ['nucleus_id' => $nucleus->id, 'user_id' => $caregiverBasic->id],
            ['permission' => NucleusPermission::Basic, 'is_super_admin' => false],
        );

        NucleusMember::updateOrCreate(
            ['nucleus_id' => $nucleus->id, 'user_id' => $caregiverFull->id],
            ['permission' => NucleusPermission::Full, 'is_super_admin' => false],
        );

        NucleusMember::updateOrCreate(
            ['nucleus_id' => $nucleus->id, 'user_id' => $caregiverEdit->id],
            ['permission' => NucleusPermission::Edit, 'is_super_admin' => false],
        );

        $benuron = Medication::firstOrCreate(
            ['nucleus_id' => $nucleus->id, 'name' => 'Ben-u-ron 1000 mg'],
            [
                'dosage_quantity' => 1.00,
                'unit_type' => 'comprimidos',
                'total_quantity' => 24.00,
                'min_quantity' => 5.00,
                'status' => MedicationStatus::Normal,
                'expiry_date' => '2027-03-31',
                'added_date' => now()->subDays(14)->toDateString(),
                'opened_at' => now()->subDays(14)->toDateString(),
                'description' => 'Tomar após o pequeno-almoço.',
            ],
        );

        $omeprazol = Medication::firstOrCreate(
            ['nucleus_id' => $nucleus->id, 'name' => 'Omeprazol 20 mg'],
            [
                'dosage_quantity' => 1.00,
                'unit_type' => 'comprimidos',
                'total_quantity' => 18.00,
                'min_quantity' => 5.00,
                'status' => MedicationStatus::Normal,
                'expiry_date' => '2027-09-30',
                'added_date' => now()->subDays(14)->toDateString(),
                'opened_at' => now()->subDays(14)->toDateString(),
                'description' => 'Tomar antes do almoço.',
            ],
        );

        $brufen = Medication::firstOrCreate(
            ['nucleus_id' => $nucleus->id, 'name' => 'Brufen 400 mg'],
            [
                'dosage_quantity' => 1.00,
                'unit_type' => 'comprimidos',
                'total_quantity' => 5.00,
                'min_quantity' => 5.00,
                'status' => MedicationStatus::LowStock,
                'expiry_date' => '2027-01-31',
                'added_date' => now()->subDays(14)->toDateString(),
                'opened_at' => now()->subDays(14)->toDateString(),
                'description' => 'Tomar após o lanche.',
            ],
        );

        // Seed physical package instances for each demo medication (idempotent)
        if ($benuron->packages()->count() === 0) {
            MedicationPackage::create([
                'medication_id' => $benuron->id,
                'label' => 'Caixa #1',
                'package_type' => 'caixa',
                'initial_quantity' => 20.00,
                'remaining_quantity' => 4.00,
                'status' => MedicationPackageStatus::Open,
                'expiry_date' => '2027-03-31',
                'opened_at' => now()->subDays(14)->toDateString(),
            ]);
            MedicationPackage::create([
                'medication_id' => $benuron->id,
                'label' => 'Caixa #2',
                'package_type' => 'caixa',
                'initial_quantity' => 20.00,
                'remaining_quantity' => 20.00,
                'status' => MedicationPackageStatus::Sealed,
                'expiry_date' => '2027-06-30',
                'opened_at' => null,
            ]);
        }

        if ($omeprazol->packages()->count() === 0) {
            MedicationPackage::create([
                'medication_id' => $omeprazol->id,
                'label' => 'Caixa #1',
                'package_type' => 'caixa',
                'initial_quantity' => 28.00,
                'remaining_quantity' => 18.00,
                'status' => MedicationPackageStatus::Open,
                'expiry_date' => '2027-09-30',
                'opened_at' => now()->subDays(14)->toDateString(),
            ]);
        }

        if ($brufen->packages()->count() === 0) {
            MedicationPackage::create([
                'medication_id' => $brufen->id,
                'label' => 'Caixa #1',
                'package_type' => 'caixa',
                'initial_quantity' => 20.00,
                'remaining_quantity' => 5.00,
                'status' => MedicationPackageStatus::Open,
                'expiry_date' => '2027-01-31',
                'opened_at' => now()->subDays(14)->toDateString(),
            ]);
        }

        $allDays = [0, 1, 2, 3, 4, 5, 6];
        $startDate = now()->subDays(7)->toDateString();

        $scheduleMorning = Schedule::firstOrCreate(
            ['nucleus_id' => $nucleus->id, 'label' => 'Manhã'],
            [
                'times_to_take' => ['08:30'],
                'week_days' => $allDays,
                'start_date' => $startDate,
                'is_active' => true,
            ],
        );
        $scheduleMorning->medications()->syncWithoutDetaching([$benuron->id => ['dose_quantity' => 1.00]]);

        $scheduleNoon = Schedule::firstOrCreate(
            ['nucleus_id' => $nucleus->id, 'label' => 'Almoço'],
            [
                'times_to_take' => ['12:30'],
                'week_days' => $allDays,
                'start_date' => $startDate,
                'is_active' => true,
            ],
        );
        $scheduleNoon->medications()->syncWithoutDetaching([$omeprazol->id => ['dose_quantity' => 1.00]]);

        $scheduleAfternoon = Schedule::firstOrCreate(
            ['nucleus_id' => $nucleus->id, 'label' => 'Tarde'],
            [
                'times_to_take' => ['16:30'],
                'week_days' => $allDays,
                'start_date' => $startDate,
                'is_active' => true,
            ],
        );
        $scheduleAfternoon->medications()->syncWithoutDetaching([$brufen->id => ['dose_quantity' => 1.00]]);

        $regimens = [
            ['schedule' => $scheduleMorning, 'medication' => $benuron, 'time' => '08:30'],
            ['schedule' => $scheduleNoon, 'medication' => $omeprazol, 'time' => '12:30'],
            ['schedule' => $scheduleAfternoon, 'medication' => $brufen, 'time' => '16:30'],
        ];

        $missedSlots = [
            '6:16:30' => true,
            '3:12:30' => true,
            '1:16:30' => true,
        ];

        $sampleConfirmedLog = null;
        $sampleMissedLog = null;

        if ($nucleus->doseLogs()->count() === 0) {
            for ($daysAgo = 7; $daysAgo >= 1; $daysAgo--) {
                $day = now()->subDays($daysAgo);

                foreach ($regimens as $regimen) {
                    [$hour, $minute] = array_map('intval', explode(':', $regimen['time']));
                    $scheduledFor = $day->copy()->setTime($hour, $minute, 0);
                    $isMissed = isset($missedSlots["{$daysAgo}:{$regimen['time']}"]);

                    $log = DoseLog::firstOrCreate(
                        [
                            'schedule_id' => $regimen['schedule']->id,
                            'medication_id' => $regimen['medication']->id,
                            'scheduled_for' => $scheduledFor,
                        ],
                        [
                            'nucleus_id' => $nucleus->id,
                            'status' => $isMissed ? DoseStatus::Missed : DoseStatus::Confirmed,
                            'consumed_dose' => $isMissed ? null : 1.00,
                            'consumed_at' => $isMissed ? null : $scheduledFor->copy()->addMinutes(4),
                            'confirmed_by' => $isMissed ? null : $patient->id,
                            'reminder_count' => $isMissed ? 3 : 0,
                            'last_reminded_at' => $isMissed ? $scheduledFor->copy()->addMinutes(30) : null,
                        ],
                    );

                    if ($isMissed) {
                        $sampleMissedLog = $log;
                    } else {
                        $sampleConfirmedLog = $log;
                    }
                }
            }

            // Today's 3 pending doses
            foreach ($regimens as $regimen) {
                [$hour, $minute] = array_map('intval', explode(':', $regimen['time']));
                $scheduledFor = now()->copy()->setTime($hour, $minute, 0);

                DoseLog::firstOrCreate(
                    [
                        'schedule_id' => $regimen['schedule']->id,
                        'medication_id' => $regimen['medication']->id,
                        'scheduled_for' => $scheduledFor,
                    ],
                    [
                        'nucleus_id' => $nucleus->id,
                        'status' => DoseStatus::Pending,
                    ],
                );
            }
        }

        $oxygenConfig = MetricConfig::firstOrCreate(
            ['nucleus_id' => $nucleus->id, 'metric_type' => 'Oxigénio'],
            [
                'unit' => '%',
                'min_limit' => 94.00,
                'max_limit' => 100.00,
                'is_active' => true,
            ],
        );

        $heartRateConfig = MetricConfig::firstOrCreate(
            ['nucleus_id' => $nucleus->id, 'metric_type' => 'Frequência Cardíaca'],
            [
                'unit' => 'bpm',
                'min_limit' => 55.00,
                'max_limit' => 105.00,
                'is_active' => true,
            ],
        );

        $oxygenReadings = [96, 97, 95, 98, 96, 97, 97];
        $heartRateReadings = [72, 74, 70, 76, 71, 73, 72];

        if ($nucleus->metricRecords()->count() === 0) {
            foreach ($oxygenReadings as $index => $reading) {
                $recordedAt = now()->subDays(6 - $index)->setTime(9, 0, 0);
                MetricRecord::create([
                    'nucleus_id' => $nucleus->id,
                    'patient_id' => $patient->id,
                    'metric_config_id' => $oxygenConfig->id,
                    'value' => $reading,
                    'unit' => '%',
                    'is_irregular' => $oxygenConfig->isValueIrregular($reading),
                    'recorded_at' => $recordedAt,
                ]);
            }

            foreach ($heartRateReadings as $index => $reading) {
                $recordedAt = now()->subDays(6 - $index)->setTime(9, 0, 0);
                MetricRecord::create([
                    'nucleus_id' => $nucleus->id,
                    'patient_id' => $patient->id,
                    'metric_config_id' => $heartRateConfig->id,
                    'value' => $reading,
                    'unit' => 'bpm',
                    'is_irregular' => $heartRateConfig->isValueIrregular($reading),
                    'recorded_at' => $recordedAt,
                ]);
            }
        }

        $homeLocation = Location::firstOrCreate(
            ['location_name' => 'Em casa'],
            [
                'latitude' => 37.7412000,
                'longitude' => -25.6756000,
            ],
        );

        if ($nucleus->locationRecords()->count() === 0) {
            LocationRecord::create([
                'location_id' => $homeLocation->id,
                'patient_id' => $patient->id,
                'nucleus_id' => $nucleus->id,
                'recorded_at' => now()->subMinutes(15),
            ]);
        }

        Channel::firstOrCreate(
            ['nucleus_id' => $nucleus->id, 'address' => 'alertas@cuidadordigital.store'],
            [
                'channel_type' => ChannelType::Email,
                'label' => 'E-mail de Alertas',
                'is_active' => true,
            ],
        );

        if ($nucleus->notifications()->count() === 0) {
            NucleusNotification::create([
                'nucleus_id' => $nucleus->id,
                'schedule_id' => $scheduleMorning->id,
                'dose_log_id' => $sampleConfirmedLog?->id,
                'event_type' => NotificationType::DoseConfirmed,
                'severity' => NotificationSeverity::Info,
                'occurred_at' => now()->subHours(4),
                'message' => 'Toma de Ben-u-ron 1000 mg confirmada.',
                'status' => NotificationStatus::Resolved,
                'resolved_at' => now()->subHours(4),
                'resolved_by' => $patient->id,
            ]);

            NucleusNotification::create([
                'nucleus_id' => $nucleus->id,
                'event_type' => NotificationType::LowStock,
                'severity' => NotificationSeverity::Warning,
                'occurred_at' => now()->subHours(2),
                'message' => 'Stock baixo para Brufen 400 mg (5 comprimidos restantes).',
                'status' => NotificationStatus::Unread,
            ]);

            NucleusNotification::create([
                'nucleus_id' => $nucleus->id,
                'schedule_id' => $scheduleAfternoon->id,
                'dose_log_id' => $sampleMissedLog?->id,
                'event_type' => NotificationType::DoseMissed,
                'severity' => NotificationSeverity::Critical,
                'occurred_at' => now()->subDay(),
                'message' => 'Toma de Brufen 400 mg não confirmada após os lembretes.',
                'status' => NotificationStatus::Pending,
            ]);
        }
    }
}
