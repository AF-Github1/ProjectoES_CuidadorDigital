<?php

namespace Database\Factories;

use App\Models\Admin;
use App\Models\AdminActionHistory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AdminActionHistory>
 */
class AdminActionHistoryFactory extends Factory
{
    protected $model = AdminActionHistory::class;

    public function definition(): array
    {
        $faker = fake('pt_PT');

        return [
            'id_admin' => Admin::factory(),
            'description' => $faker->randomElement([
                'Atualizou ficha de equipamento no catálogo.',
                'Registou devolução de aluguer e libertou equipamento.',
                'Aprovou pedido de extensão de aluguer.',
                'Atribuiu técnicos a pedido de suporte técnico.',
                'Atualizou estado de manutenção de equipamento.',
                'Editou dados de contacto de cliente.',
            ]),
            'action_date' => $faker->dateTimeBetween('-6 months', 'now'),
        ];
    }
}
