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

        // Clear any active overdue-ticket claim atomically inside the command transaction.
        if ($this->rental->claimed_by_admin_id !== null || $this->rental->claimed_at !== null) {
            $this->rental->forceFill([
                'claimed_by_admin_id' => null,
                'claimed_at' => null,
            ])->save();
        }

        return $this->rental->fresh();
    }

    public function adminDescription(): string
    {
        return "Registou a devolução do aluguer #{$this->rental->id_record} em {$this->date->toDateString()}.";
    }
}
