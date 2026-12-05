<?php

namespace App\Enums;

enum NucleusPermission: string
{
    case Basic = 'basic';
    case Edit = 'edit';
    case Full = 'full';

    public function label(): string
    {
        return match ($this) {
            self::Basic => 'Acesso básico',
            self::Edit => 'Edição',
            self::Full => 'Administração completa',
        };
    }

    public function canEdit(): bool
    {
        return $this === self::Edit || $this === self::Full;
    }

    public function isFull(): bool
    {
        return $this === self::Full;
    }

    public function rank(): int
    {
        return match ($this) {
            self::Basic => 1,
            self::Edit => 2,
            self::Full => 3,
        };
    }
}
