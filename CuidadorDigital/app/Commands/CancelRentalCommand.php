<?php

namespace App\Commands;

use App\Commands\Contracts\Command;
use App\Commands\Contracts\DescribesAdminAction;
use App\Models\RentalRecord;

class CancelRentalCommand implements Command, DescribesAdminAction
{
    public function __construct(
        private RentalRecord $rental,
    ) {}

    public function execute(): RentalRecord
    {
        $this->rental->state()->cancel();

        return $this->rental->fresh();
    }

    public function adminDescription(): string
    {
        return "Cancelou o aluguer #{$this->rental->id_record}.";
    }
}
