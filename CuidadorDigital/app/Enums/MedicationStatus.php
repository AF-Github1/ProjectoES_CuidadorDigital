<?php

namespace App\Enums;

enum MedicationStatus: string
{
    case Normal = 'normal';
    case LowStock = 'low_stock';
    case OutOfStock = 'out_of_stock';
    case Expired = 'expired';

    public function label(): string
    {
        return match ($this) {
            self::Normal => 'Stock normal',
            self::LowStock => 'Stock baixo',
            self::OutOfStock => 'Sem stock',
            self::Expired => 'Fora de validade',
        };
    }
}
