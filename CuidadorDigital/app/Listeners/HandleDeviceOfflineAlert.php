<?php

namespace App\Listeners;

use App\Enums\NotificationSeverity;
use App\Enums\NotificationType;
use App\Events\DeviceOfflineEvent;
use App\Services\AlertPipelineService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Str;

class HandleDeviceOfflineAlert implements ShouldQueue
{
    use InteractsWithQueue;

    public bool $deleteWhenMissingModels = true;

    public function __construct(
        private readonly AlertPipelineService $alertPipeline,
    ) {}

    public function handle(DeviceOfflineEvent $event): void
    {
        $nucleus = $event->nucleus->fresh(['patient', 'config']);
        if ($nucleus === null) {
            return;
        }

        $patientName = $nucleus->patient ? Str::before($nucleus->patient->name, ' ') : $nucleus->name;
        $timeout = $nucleus->config?->device_timeout_minutes ?? 30;

        $this->alertPipeline->recordAndDispatch(
            nucleus: $nucleus,
            type: NotificationType::DeviceOffline,
            severity: NotificationSeverity::Critical,
            message: "Dispositivo de {$patientName} sem sinal há mais de {$timeout} minutos.",
            sendExternal: true,
        );
    }
}
