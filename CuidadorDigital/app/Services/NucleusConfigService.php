<?php

namespace App\Services;

use App\Models\Nucleus;
use App\Models\NucleusConfig;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class NucleusConfigService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Nucleus $nucleus, array $data): NucleusConfig
    {
        return DB::transaction(function () use ($nucleus, $data): NucleusConfig {
            if (isset($data['nucleus_name']) && is_string($data['nucleus_name']) && trim($data['nucleus_name']) !== '') {
                $nucleus->forceFill(['name' => trim($data['nucleus_name'])])->save();
            }

            $config = NucleusConfig::updateOrCreate(
                ['nucleus_id' => $nucleus->id],
                [
                    'notification_interval_minutes' => (int) $data['notification_interval_minutes'],
                    'notification_retries' => (int) $data['notification_retries'],
                    'device_timeout_minutes' => (int) $data['device_timeout_minutes'],
                ],
            );

            Log::info('nucleus.config_updated', [
                'nucleus_id' => $nucleus->id,
                'notification_interval_minutes' => $config->notification_interval_minutes,
                'notification_retries' => $config->notification_retries,
                'device_timeout_minutes' => $config->device_timeout_minutes,
            ]);

            return $config;
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function exportSettingsJson(Nucleus $nucleus, User $user): array
    {
        $nucleus->loadMissing(['config', 'schedules.medications', 'metricConfigs', 'channels']);

        return [
            'exported_at' => now()->toIso8601String(),
            'account' => [
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role->value,
            ],
            'nucleus' => [
                'id' => $nucleus->id,
                'name' => $nucleus->name,
                'device_status' => $nucleus->device_status->value,
            ],
            'config' => [
                'notification_interval_minutes' => $nucleus->config?->notification_interval_minutes ?? 10,
                'notification_retries' => $nucleus->config?->notification_retries ?? 3,
                'device_timeout_minutes' => $nucleus->config?->device_timeout_minutes ?? 30,
            ],
            'schedules' => $nucleus->schedules->map(fn ($s): array => [
                'label' => $s->label,
                'times_to_take' => $s->times_to_take,
                'week_days' => $s->week_days,
                'start_date' => $s->start_date?->toDateString(),
                'end_date' => $s->end_date?->toDateString(),
                'is_active' => $s->is_active,
                'medications' => $s->medications->pluck('name')->values()->all(),
            ])->values()->all(),
            'metric_configs' => $nucleus->metricConfigs->map(fn ($m): array => [
                'metric_type' => $m->metric_type,
                'unit' => $m->unit,
                'min_limit' => $m->min_limit,
                'max_limit' => $m->max_limit,
                'is_active' => $m->is_active,
            ])->values()->all(),
            'channels' => $user->can('manageChannels', $nucleus)
                ? $nucleus->channels->where('is_active', true)->map(fn ($c): array => [
                    'channel_type' => $c->channel_type->value,
                    'label' => $c->label,
                    'address' => $c->address,
                ])->values()->all()
                : [],
        ];
    }
}
