<?php

namespace App\States\Rental;

use App\Enums\RentalStatus;
use Carbon\CarbonInterface;

class ReservedState extends RentalState
{
    public function name(): RentalStatus
    {
        return RentalStatus::Reserved;
    }

    public function badgeColor(): string
    {
        return 'status-reserved';
    }

    public function allowedActions(): array
    {
        return ['deliver', 'cancel', 'extend'];
    }

    public function deliver(): void
    {
        $this->rental->order_status = RentalStatus::Active;
        $this->rental->save();
    }

    public function cancel(): void
    {
        $this->rental->order_status = RentalStatus::Cancelled;
        $this->rental->save();
    }

    public function extend(CarbonInterface $newUntil, float $extraPrice): void
    {
        $this->rental->max_return_date = $newUntil->toDateString();
        $this->rental->price = round((float) ($this->rental->price ?? 0) + $extraPrice, 2);
        $this->rental->save();
    }
}
