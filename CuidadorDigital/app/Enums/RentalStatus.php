<?php

namespace App\Enums;

enum RentalStatus: string
{
    case PendingPayment = 'pending_payment';
    case Reserved = 'reserved';
    case Active = 'active';
    case Returned = 'returned';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::PendingPayment => 'Pagamento pendente',
            self::Reserved => 'Reservado',
            self::Active => 'Ativo',
            self::Returned => 'Devolvido',
            self::Cancelled => 'Cancelado',
        };
    }

    public static function blockingValues(): array
    {
        return [
            self::Reserved->value,
            self::Active->value,
        ];
    }
}
