<?php

namespace App\States\Rental;

use App\Enums\RentalStatus;
use App\Models\RentalRecord;

class RentalStateFactory
{
    public static function for(RentalRecord $rental): RentalState
    {
        $status = $rental->order_status instanceof RentalStatus
            ? $rental->order_status
            : RentalStatus::from((string) $rental->order_status);

        return match ($status) {
            RentalStatus::PendingPayment => new PendingPaymentState($rental),
            RentalStatus::Reserved => new ReservedState($rental),
            RentalStatus::Active => new ActiveState($rental),
            RentalStatus::Returned => new ReturnedState($rental),
            RentalStatus::Cancelled => new CancelledState($rental),
        };
    }
}
