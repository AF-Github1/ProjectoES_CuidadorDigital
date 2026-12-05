<?php

namespace App\Policies;

use App\Enums\RentalStatus;
use App\Models\Admin;
use App\Models\Client;
use App\Models\RentalRecord;

class RentalRecordPolicy
{
    public function view(Client|Admin $user, RentalRecord $rental): bool
    {
        if ($user instanceof Admin) {
            return true;
        }

        return (int) $rental->id_user === (int) $user->id_user;
    }

    public function cancel(Client|Admin $user, RentalRecord $rental): bool
    {
        if ($user instanceof Admin) {
            return $user->isFull()
                && in_array($rental->order_status, [RentalStatus::PendingPayment, RentalStatus::Reserved], true);
        }

        return (int) $rental->id_user === (int) $user->id_user
            && in_array($rental->order_status, [RentalStatus::PendingPayment, RentalStatus::Reserved], true);
    }

    public function extend(Client|Admin $user, RentalRecord $rental): bool
    {
        return $user instanceof Client && (int) $rental->id_user === (int) $user->id_user;
    }

    public function requestSupport(Client|Admin $user, RentalRecord $rental): bool
    {
        return $user instanceof Client && (int) $rental->id_user === (int) $user->id_user;
    }

    public function return(Client|Admin $user, RentalRecord $rental): bool
    {
        return $user instanceof Client && (int) $rental->id_user === (int) $user->id_user;
    }

    public function forceUpdate(Client|Admin $user, RentalRecord $rental): bool
    {
        return $user instanceof Admin && $user->isFull();
    }
}
