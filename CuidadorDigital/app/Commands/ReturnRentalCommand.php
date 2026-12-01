<?php

namespace App\Commands;

use App\Commands\Contracts\Command;
use App\Commands\Contracts\DescribesAdminAction;
use App\Models\RentalRecord;
use Carbon\CarbonInterface;

class ReturnRentalCommand implements Command, DescribesAdminAction
{
    private CarbonInterface $date;

    public function __construct(
        private RentalRecord $rental,
        ?CarbonInterface $date = null,
    ) {
        $this->date = $date ?? now();
    }

    public function execute(): RentalRecord
    {
        $this->rental->state()->return($this->date);

        return $this->rental->fresh();
    }

    public function adminDescription(): string
    {
        return "Registou a devolução do aluguer #{$this->rental->id_record} em {$this->date->toDateString()}.";
    }
}
