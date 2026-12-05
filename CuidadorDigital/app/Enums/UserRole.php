<?php

namespace App\Enums;

enum UserRole: string
{
    case Patient = 'patient';
    case Caregiver = 'caregiver';

    public function label(): string
    {
        return match ($this) {
            self::Patient => 'Utente',
            self::Caregiver => 'Cuidador',
        };
    }
}
