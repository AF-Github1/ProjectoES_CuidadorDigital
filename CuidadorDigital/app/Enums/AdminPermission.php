<?php

namespace App\Enums;

enum AdminPermission: string
{
    case Full = 'full';
    case Partial = 'partial';
    case ReadOnly = 'read_only';

    public function label(): string
    {
        return match ($this) {
            self::Full => 'Acesso total',
            self::Partial => 'Acesso parcial',
            self::ReadOnly => 'Só leitura',
        };
    }
}
