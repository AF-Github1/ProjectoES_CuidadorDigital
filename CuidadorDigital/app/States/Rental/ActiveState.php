<?php

namespace App\States\Rental;

use App\Enums\RentalStatus;
use Carbon\CarbonInterface;

class ActiveState extends RentalState
{
    public function name(): RentalStatus
    {
        return RentalStatus::Active;
    }

    public function badgeColor(): string
    {
        return 'status-active';
    }

    public function allowedActions(): array
    {
        return ['return', 'extend'];
    }

    public function return(CarbonInterface $date): void
    {
        $this->rental->order_status = RentalStatus::Returned;
        $this->rental->return_date = $date->toDateString();
        $this->rental->save();
    }

    public function extend(CarbonInterface $newUntil, float $extraPrice): void
    {
        $this->rental->max_return_date = $newUntil->toDateString();
        $this->rental->price = round((float) ($this->rental->price ?? 0) + $extraPrice, 2);
        $this->rental->save();
    }
}
