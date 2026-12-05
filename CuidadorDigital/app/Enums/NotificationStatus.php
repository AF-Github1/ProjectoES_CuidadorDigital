<?php

namespace App\Enums;

enum NotificationStatus: string
{
    case Unread = 'unread';
    case Pending = 'pending';
    case Resolved = 'resolved';

    public function label(): string
    {
        return match ($this) {
            self::Unread => 'Por ler',
            self::Pending => 'Pendente',
            self::Resolved => 'Resolvida',
        };
    }
}
