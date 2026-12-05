<?php

namespace App\Enums;

enum DoseStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Missed = 'missed';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pendente',
            self::Confirmed => 'Tomado',
            self::Missed => 'Não tomado',
        };
    }
}
