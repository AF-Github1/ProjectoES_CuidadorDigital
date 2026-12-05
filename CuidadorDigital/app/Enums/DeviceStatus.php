<?php

namespace App\Enums;

enum DeviceStatus: string
{
    case Online = 'online';
    case Offline = 'offline';
    case Unknown = 'unknown';

    public function label(): string
    {
        return match ($this) {
            self::Online => 'Ligado',
            self::Offline => 'Sem sinal',
            self::Unknown => 'Desconhecido',
        };
    }
}
