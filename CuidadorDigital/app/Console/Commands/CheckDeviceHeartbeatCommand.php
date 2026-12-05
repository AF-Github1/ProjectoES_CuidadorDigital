<?php

namespace App\Console\Commands;

use App\Enums\DeviceStatus;
use App\Events\DeviceOfflineEvent;
use App\Models\Nucleus;
use Illuminate\Console\Command;

class CheckDeviceHeartbeatCommand extends Command
{
    protected $signature = 'devices:check-heartbeat';

    protected $description = 'Deteta dispositivos IoT sem comunicação acima do tempo limite configurado.';

    public function handle(): int
    {
        $now = now();

        Nucleus::query()
            ->with('config')
            ->where('device_status', DeviceStatus::Online->value)
            ->whereNotNull('last_device_heartbeat_at')
            ->chunkById(100, function ($nuclei) use ($now): void {
                foreach ($nuclei as $nucleus) {
                    $timeoutMinutes = max(1, (int) ($nucleus->config?->device_timeout_minutes ?? 30));

                    if ($nucleus->last_device_heartbeat_at->copy()->addMinutes($timeoutMinutes)->lt($now)) {
                        $nucleus->forceFill([
                            'device_status' => DeviceStatus::Offline,
                        ])->save();

                        DeviceOfflineEvent::dispatch($nucleus);
                    }
                }
            });

        return self::SUCCESS;
    }
}
