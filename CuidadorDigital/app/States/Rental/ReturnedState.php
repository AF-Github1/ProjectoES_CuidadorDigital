<?php

namespace App\States\Rental;

use App\Enums\RentalStatus;

class ReturnedState extends RentalState
{
    public function name(): RentalStatus
    {
        return RentalStatus::Returned;
    }

    public function badgeColor(): string
    {
        return 'status-returned';
    }

    public function allowedActions(): array
    {
        return [];
    }
}
