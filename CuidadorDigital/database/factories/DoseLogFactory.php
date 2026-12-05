<?php

namespace Database\Factories;

use App\Enums\DoseStatus;
use App\Models\DoseLog;
use App\Models\Medication;
use App\Models\Nucleus;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DoseLog>
 */
class DoseLogFactory extends Factory
{
    public function definition(): array
    {
        return [
            'nucleus_id' => Nucleus::factory(),
            'schedule_id' => fn (array $attributes) => Schedule::factory()->create(['nucleus_id' => $attributes['nucleus_id']])->id,
            'medication_id' => fn (array $attributes) => Medication::factory()->create(['nucleus_id' => $attributes['nucleus_id']])->id,
            'scheduled_for' => now()->startOfHour(),
            'status' => DoseStatus::Pending,
            'consumed_dose' => null,
            'consumed_at' => null,
            'confirmed_by' => null,
            'reminder_count' => 0,
            'last_reminded_at' => null,
        ];
    }

    public function confirmed(?User $user = null): static
    {
        return $this->state(fn () => [
            'status' => DoseStatus::Confirmed,
            'consumed_dose' => 1.00,
            'consumed_at' => now(),
            'confirmed_by' => $user?->id ?? User::factory(),
        ]);
    }

    public function missed(): static
    {
        return $this->state(fn () => [
            'status' => DoseStatus::Missed,
            'consumed_dose' => null,
            'consumed_at' => null,
            'reminder_count' => 3,
            'last_reminded_at' => now()->subMinutes(10),
        ]);
    }
}
