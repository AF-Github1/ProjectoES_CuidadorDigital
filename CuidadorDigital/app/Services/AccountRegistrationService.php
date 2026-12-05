<?php

namespace App\Services;

use App\Enums\DeviceStatus;
use App\Enums\NucleusPermission;
use App\Enums\UserRole;
use App\Models\Nucleus;
use App\Models\NucleusConfig;
use App\Models\NucleusMember;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class AccountRegistrationService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function register(array $data): User
    {
        return DB::transaction(function () use ($data): User {
            $role = $data['role'] instanceof UserRole
                ? $data['role']
                : UserRole::from((string) $data['role']);

            $user = User::create([
                'name' => trim((string) $data['name']),
                'email' => mb_strtolower(trim((string) $data['email'])),
                'phone' => isset($data['phone']) && $data['phone'] !== '' ? trim((string) $data['phone']) : null,
                'password' => $data['password'],
                'role' => $role,
                'birth_date' => $data['birth_date'] ?? null,
                'conditions' => $data['conditions'] ?? null,
            ]);

            if ($role === UserRole::Patient) {
                $firstName = Str::before($user->name, ' ');

                $nucleus = Nucleus::create([
                    'name' => 'Núcleo de '.$firstName,
                    'patient_id' => $user->id,
                    'super_admin_id' => $user->id,
                    'device_status' => DeviceStatus::Unknown,
                ]);

                NucleusMember::create([
                    'nucleus_id' => $nucleus->id,
                    'user_id' => $user->id,
                    'permission' => NucleusPermission::Full,
                    'is_super_admin' => true,
                ]);

                NucleusConfig::create([
                    'nucleus_id' => $nucleus->id,
                    'notification_interval_minutes' => 10,
                    'notification_retries' => 3,
                    'device_timeout_minutes' => 30,
                ]);
            }

            Log::info('user.registered', [
                'user_id' => $user->id,
                'role' => $user->role->value,
            ]);

            return $user;
        });
    }
}
