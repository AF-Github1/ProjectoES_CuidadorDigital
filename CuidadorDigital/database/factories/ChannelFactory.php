<?php

namespace Database\Factories;

use App\Enums\ChannelType;
use App\Models\Channel;
use App\Models\Nucleus;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Channel>
 */
class ChannelFactory extends Factory
{
    public function definition(): array
    {
        return [
            'nucleus_id' => Nucleus::factory(),
            'channel_type' => ChannelType::Email,
            'label' => 'Alertas por e-mail',
            'address' => fake()->safeEmail(),
            'is_active' => true,
            'last_error' => null,
        ];
    }

    public function webhook(): static
    {
        return $this->state(fn () => [
            'channel_type' => ChannelType::Webhook,
            'label' => 'Webhook de alertas',
            'address' => 'https://example.com/webhooks/cuidador',
        ]);
    }
}
