<?php

namespace Database\Factories;

use App\Enums\NucleusPermission;
use App\Models\InviteLink;
use App\Models\Nucleus;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<InviteLink>
 */
class InviteLinkFactory extends Factory
{
    public function definition(): array
    {
        return [
            'nucleus_id' => Nucleus::factory(),
            'created_by' => User::factory(),
            'token' => Str::random(64),
            'code' => strtoupper(Str::random(8)),
            'permission' => NucleusPermission::Basic,
            'expires_at' => now()->addHours(48),
            'used_at' => null,
            'used_by' => null,
        ];
    }

    public function expired(): static
    {
        return $this->state(fn () => [
            'expires_at' => now()->subHour(),
        ]);
    }

    public function used(?User $user = null): static
    {
        return $this->state(fn () => [
            'used_at' => now()->subMinutes(15),
            'used_by' => $user?->id ?? User::factory(),
        ]);
    }
}
