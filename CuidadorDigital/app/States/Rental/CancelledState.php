<?php

namespace App\States\Rental;

use App\Enums\RentalStatus;

class CancelledState extends RentalState
{
    public function name(): RentalStatus
    {
        return RentalStatus::Cancelled;
    }

    public function badgeColor(): string
    {
        return 'status-cancelled';
    }

    public function allowedActions(): array
    {
        return [];
    }
}
