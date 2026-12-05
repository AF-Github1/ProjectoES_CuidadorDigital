<?php

namespace App\Enums;

enum ChannelType: string
{
    case Email = 'email';
    case Webhook = 'webhook';
    case Whatsapp = 'whatsapp';

    public function label(): string
    {
        return match ($this) {
            self::Email => 'E-mail',
            self::Webhook => 'Webhook',
            self::Whatsapp => 'WhatsApp',
        };
    }
}
