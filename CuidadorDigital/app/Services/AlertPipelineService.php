<?php

namespace App\Services;

use App\Enums\NotificationSeverity;
use App\Enums\NotificationStatus;
use App\Enums\NotificationType;
use App\Events\NucleusAlertBroadcastEvent;
use App\Jobs\SendExternalChannelAlertJob;
use App\Models\Nucleus;
use App\Models\NucleusNotification;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class AlertPipelineService
# Trata de envio de alertas ao nucleo, gravando o pedido em DB, dissiminando evento, colocação em queue
{
    /**
     * @param  array{schedule_id?: ?int, dose_log_id?: ?int, metric_config_id?: ?int}  $refs
     */
    public function recordAndDispatch(
        Nucleus $nucleus,
        NotificationType $type,
        NotificationSeverity $severity,
        string $message,
        array $refs = [],
        bool $sendExternal = true,
    ): NucleusNotification { # criação de notificação
        $notification = NucleusNotification::create([
            'nucleus_id' => $nucleus->id,
            'schedule_id' => $refs['schedule_id'] ?? null,
            'dose_log_id' => $refs['dose_log_id'] ?? null,
            'metric_config_id' => $refs['metric_config_id'] ?? null,
            'event_type' => $type,
            'severity' => $severity,
            'occurred_at' => now(),
            'message' => Str::limit($message, 252),
            'status' => NotificationStatus::Unread,
        ]);

        $this->broadcastNotification($notification); # função definida em baixo, para envio de notificação
        if ($sendExternal) { # pedido em queue SQS
            $activeChannels = $nucleus->channels()->active()->get();

            foreach ($activeChannels as $channel) {
                SendExternalChannelAlertJob::dispatch($channel, $notification);
            }
        }

        DashboardService::forgetForNucleus($nucleus->id); # actualização de cache para com o dashboard
        Cache::forget("live_state:nucleus:{$nucleus->id}");

        Log::info('alert.dispatched', [
            'nucleus_id' => $nucleus->id,
            'notification_id' => $notification->id,
            'event_type' => $type->value,
            'severity' => $severity->value,
            'send_external' => $sendExternal,
        ]);

        return $notification;
    }

    public function broadcastNotification(NucleusNotification $notification): void 
     # envio da notificação
    {
        NucleusAlertBroadcastEvent::dispatch($notification->nucleus_id, [
            'notification_id' => $notification->id,
            'event_type' => $notification->event_type->value,
            'severity' => $notification->severity->value,
            'message' => $notification->message,
            'occurred_at' => $notification->occurred_at->toIso8601String(),
            'home_refresh' => true,
        ]);
    }
}
