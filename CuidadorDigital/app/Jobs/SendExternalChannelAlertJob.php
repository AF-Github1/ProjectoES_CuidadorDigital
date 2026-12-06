<?php

namespace App\Jobs;

use App\Enums\ChannelType;
use App\Enums\NotificationSeverity;
use App\Enums\NotificationType;
use App\Mail\AlertNotificationMail;
use App\Models\Channel;
use App\Models\NucleusNotification;
use App\Services\AlertPipelineService;
use App\Services\ChannelService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class SendExternalChannelAlertJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 3;

    public bool $deleteWhenMissingModels = true;

    /**
     * @var list<int>
     */
    public array $backoff = [30, 120, 300];

    public function __construct(
        public readonly Channel $channel,
        public readonly NucleusNotification $alertNotification,
    ) {}

    public function handle(): void
    {
        $channel = $this->channel->fresh() ?? $this->channel;
        if (! $channel->is_active) {
            return;
        }

        $nucleus = $channel->nucleus;

        if ($channel->channel_type === ChannelType::Email) {
            Mail::to($channel->address)->send(new AlertNotificationMail($this->alertNotification, $nucleus));
        } else {
            if (! ChannelService::isSafeExternalUrl($channel->address)) {
                throw new RuntimeException('Endereço externo bloqueado por segurança.');
            }

            $payload = [
                'event' => $this->alertNotification->event_type->value,
                'severity' => $this->alertNotification->severity->value,
                'nucleus_id' => $nucleus->id,
                'nucleus_name' => $nucleus->name,
                'notification_id' => $this->alertNotification->id,
                'message' => $this->alertNotification->message,
                'occurred_at' => $this->alertNotification->occurred_at?->toIso8601String() ?? now()->toIso8601String(),
            ];

            $jsonPayload = json_encode($payload, JSON_THROW_ON_ERROR);
            $signature = hash_hmac('sha256', $jsonPayload, (string) config('app.key'));

            $response = Http::timeout(8)
                ->withHeaders([
                    'X-Cuidador-Event' => $this->alertNotification->event_type->value,
                    'X-Cuidador-Signature' => $signature,
                ])
                ->withBody($jsonPayload, 'application/json')
                ->post($channel->address);

            $response->throw();
        }

        if ($channel->last_error !== null) {
            $channel->forceFill(['last_error' => null])->save();
        }
    }

    public function failed(Throwable $exception): void
    {
        $channel = $this->channel->fresh() ?? $this->channel;
        $notification = $this->alertNotification->exists
            ? ($this->alertNotification->fresh() ?? $this->alertNotification)
            : null;

        $channel->forceFill([
            'last_error' => Str::limit($exception->getMessage(), 500),
        ])->save();

        if ($notification !== null) {
            $notification->forceFill([
                'external_delivery_failed' => true,
            ])->save();
        }

        Log::error('channel.delivery_failed', [
            'channel_id' => $channel->id,
            'nucleus_id' => $channel->nucleus_id,
            'channel_type' => $channel->channel_type->value,
            'error' => $exception->getMessage(),
        ]);

        if ($channel->nucleus === null) {
            return;
        }

        // Prevent recursive external dispatch loops when notifying about a channel failure.
        app(AlertPipelineService::class)->recordAndDispatch(
            nucleus: $channel->nucleus,
            type: NotificationType::ChannelFailure,
            severity: NotificationSeverity::Warning,
            message: Str::limit("Falha ao enviar alerta para o canal {$channel->channel_type->label()} ({$channel->address}).", 252),
            sendExternal: false,
        );
    }
}
