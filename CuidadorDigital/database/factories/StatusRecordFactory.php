<?php

namespace Database\Factories;

use App\Models\Equipment;
use App\Models\StatusRecord;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StatusRecord>
 */
class StatusRecordFactory extends Factory
{
    protected $model = StatusRecord::class;

    public function definition(): array
    {
        $faker = fake('pt_PT');
        $status = $faker->randomElement(['maintenance', 'breakdown', 'inspection']);
        $reasons = [
            'maintenance' => 'Manutenção preventiva periódica e revisão hidráulica.',
            'breakdown' => 'Avaria no sistema elétrico detetada em obra.',
            'inspection' => 'Inspeção técnica obrigatória de segurança.',
        ];

        $start = now()->subDays($faker->numberBetween(5, 45));

        return [
            'pin' => Equipment::factory(),
            'status' => $status,
            'start_date' => $start,
            'end_date' => $start->copy()->addDays($faker->numberBetween(2, 7)),
            'reason' => $reasons[$status],
        ];
    }

    public function open(): static
    {
        return $this->state(fn () => [
            'start_date' => now()->subDays(fake()->numberBetween(1, 10)),
            'end_date' => null,
        ]);
    }

    public function closed(): static
    {
        return $this->state(function () {
            $start = now()->subDays(fake()->numberBetween(15, 60));

            return [
                'start_date' => $start,
                'end_date' => $start->copy()->addDays(fake()->numberBetween(1, 10)),
            ];
        });
    }
}
