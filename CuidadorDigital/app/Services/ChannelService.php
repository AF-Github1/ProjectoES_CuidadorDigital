<?php

namespace App\Services;

use App\Enums\ChannelType;
use App\Enums\NotificationSeverity;
use App\Enums\NotificationStatus;
use App\Enums\NotificationType;
use App\Jobs\SendExternalChannelAlertJob;
use App\Models\Channel;
use App\Models\Nucleus;
use App\Models\NucleusNotification;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use Throwable;

class ChannelService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(Nucleus $nucleus, array $data): Channel
    {
        $type = $data['channel_type'] instanceof ChannelType
            ? $data['channel_type']
            : ChannelType::from((string) $data['channel_type']);

        $address = trim((string) $data['address']);
        $this->validateAddressForType($type, $address);

        $channel = Channel::create([
            'nucleus_id' => $nucleus->id,
            'channel_type' => $type,
            'label' => isset($data['label']) && $data['label'] !== '' ? trim((string) $data['label']) : null,
            'address' => $address,
            'is_active' => $data['is_active'] ?? true,
        ]);

        Log::info('channel.created', [
            'nucleus_id' => $nucleus->id,
            'channel_id' => $channel->id,
            'channel_type' => $type->value,
        ]);

        return $channel;
    }

    public function delete(Channel $channel): void
    {
        $channelId = $channel->id;
        $nucleusId = $channel->nucleus_id;
        $channel->delete();

        Log::info('channel.deleted', [
            'nucleus_id' => $nucleusId,
            'channel_id' => $channelId,
        ]);
    }

    public function testChannel(Channel $channel): bool
    {
        $nucleus = $channel->nucleus;
        $probe = new NucleusNotification([
            'nucleus_id' => $nucleus->id,
            'event_type' => NotificationType::DoseReminder,
            'severity' => NotificationSeverity::Info,
            'occurred_at' => now(),
            'message' => "Mensagem de teste do Cuidador Digital para o núcleo {$nucleus->name}.",
            'status' => NotificationStatus::Resolved,
        ]);

        try {
            (new SendExternalChannelAlertJob($channel, $probe))->handle();

            return true;
        } catch (Throwable $e) {
            $channel->forceFill(['last_error' => $e->getMessage()])->save();

            return false;
        }
    }

    private function validateAddressForType(ChannelType $type, string $address): void
    {
        if ($type === ChannelType::Email && filter_var($address, FILTER_VALIDATE_EMAIL) === false) {
            throw new InvalidArgumentException('O endereço do canal de e-mail é inválido.');
        }

        if ($type === ChannelType::Webhook && filter_var($address, FILTER_VALIDATE_URL) === false) {
            throw new InvalidArgumentException('O URL do webhook é inválido.');
        }
    }
}
