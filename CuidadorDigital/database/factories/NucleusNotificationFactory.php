<?php

namespace Database\Factories;

use App\Enums\NotificationSeverity;
use App\Enums\NotificationStatus;
use App\Enums\NotificationType;
use App\Models\Nucleus;
use App\Models\NucleusNotification;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<NucleusNotification>
 */
class NucleusNotificationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'nucleus_id' => Nucleus::factory(),
            'schedule_id' => null,
            'dose_log_id' => null,
            'metric_config_id' => null,
            'event_type' => NotificationType::DoseConfirmed,
            'severity' => NotificationSeverity::Info,
            'occurred_at' => now(),
            'message' => 'Toma de medicação confirmada.',
            'status' => NotificationStatus::Unread,
            'resolved_at' => null,
            'resolved_by' => null,
            'external_delivery_failed' => false,
        ];
    }

    public function alert(): static
    {
        return $this->state(fn () => [
            'event_type' => NotificationType::DoseMissed,
            'severity' => NotificationSeverity::Critical,
            'message' => 'Toma de medicação em falta.',
            'status' => NotificationStatus::Pending,
        ]);
    }

    public function resolved(?User $resolver = null): static
    {
        return $this->state(fn () => [
            'status' => NotificationStatus::Resolved,
            'resolved_at' => now(),
            'resolved_by' => $resolver?->id ?? User::factory(),
        ]);
    }
}
