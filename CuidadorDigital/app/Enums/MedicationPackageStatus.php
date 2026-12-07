<?php

namespace App\Enums;

enum MedicationPackageStatus: string
{
    case Sealed = 'sealed';
    case Open = 'open';
    case Empty = 'empty';
    case Expired = 'expired';
    case Discarded = 'discarded';

    public function label(): string
    {
        return match ($this) {
            self::Sealed => 'Por abrir',
            self::Open => 'Aberta',
            self::Empty => 'Vazia',
            self::Expired => 'Fora de validade',
            self::Discarded => 'Descartada',
        };
    }

    public function countsTowardsStock(): bool
    {
        return in_array($this, [self::Sealed, self::Open], true);
    }
}
