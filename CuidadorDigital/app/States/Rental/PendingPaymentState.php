<?php

namespace App\States\Rental;

use App\Enums\RentalStatus;

class PendingPaymentState extends RentalState
{
    public function name(): RentalStatus
    {
        return RentalStatus::PendingPayment;
    }

    public function badgeColor(): string
    {
        return 'status-pending';
    }

    public function allowedActions(): array
    {
        return ['pay', 'cancel'];
    }

    public function pay(): void
    {
        $this->rental->order_status = RentalStatus::Reserved;
        $this->rental->save();
    }

    public function cancel(): void
    {
        $this->rental->order_status = RentalStatus::Cancelled;
        $this->rental->save();
    }
}
