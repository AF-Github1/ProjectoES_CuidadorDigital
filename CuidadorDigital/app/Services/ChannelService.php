<?php

namespace App\Services;

use App\Enums\ChannelType;
use App\Enums\NotificationSeverity;
use App\Enums\NotificationStatus;
use App\Enums\NotificationType;
use App\Exceptions\DomainException;
use App\Jobs\SendExternalChannelAlertJob;
use App\Models\Channel;
use App\Models\Nucleus;
use App\Models\NucleusNotification;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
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
        if (! $channel->is_active) {
            $channel->forceFill(['last_error' => 'Canal inativo: ative o canal antes de testar.'])->save();

            return false;
        }

        if (in_array($channel->channel_type, [ChannelType::Webhook, ChannelType::Whatsapp], true)
            && ! self::isSafeExternalUrl($channel->address)
        ) {
            $channel->forceFill(['last_error' => 'Endereço externo bloqueado por segurança.'])->save();

            return false;
        }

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
            Log::warning('channel.test_failed', [
                'channel_id' => $channel->id,
                'nucleus_id' => $channel->nucleus_id,
                'error' => $e->getMessage(),
            ]);

            $channel->forceFill([
                'last_error' => Str::limit('Falha ao contactar o canal configurado. Verifique o endereço e tente novamente.', 255),
            ])->save();

            return false;
        }
    }

    public static function isSafeExternalUrl(string $url): bool
    {
        $parts = parse_url($url);
        if (! is_array($parts)) {
            return false;
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower(trim((string) ($parts['host'] ?? ''), '[]'));

        if (! in_array($scheme, ['http', 'https'], true) || $host === '') {
            return false;
        }

        if (
            $host === 'localhost'
            || str_ends_with($host, '.localhost')
            || str_ends_with($host, '.local')
            || str_ends_with($host, '.internal')
        ) {
            return false;
        }

        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            return filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
        }

        $resolved = @gethostbynamel($host);
        if (is_array($resolved)) {
            foreach ($resolved as $ip) {
                if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
                    return false;
                }
            }
        }

        return true;
    }

    private function validateAddressForType(ChannelType $type, string $address): void
    {
        if ($type === ChannelType::Email && filter_var($address, FILTER_VALIDATE_EMAIL) === false) {
            throw new DomainException('O endereço do canal de e-mail é inválido.', 422);
        }

        if (in_array($type, [ChannelType::Webhook, ChannelType::Whatsapp], true)) {
            if (filter_var($address, FILTER_VALIDATE_URL) === false || ! self::isSafeExternalUrl($address)) {
                throw new DomainException('O URL do canal deve apontar para um endereço público válido.', 422);
            }
        }
    }
}
