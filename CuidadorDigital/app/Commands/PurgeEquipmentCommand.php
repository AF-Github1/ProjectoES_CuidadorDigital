<?php

namespace App\Commands;

use App\Commands\Contracts\Command;
use App\Commands\Contracts\DescribesAdminAction;
use App\Enums\RentalStatus;
use App\Exceptions\InvalidRentalTransition;
use App\Models\Equipment;

class PurgeEquipmentCommand implements Command, DescribesAdminAction
{
    private int $pin;

    private int $deletedStatusRecords = 0;

    private int $detachedRentals = 0;

    public function __construct(
        private Equipment $equipment,
    ) {
        $this->pin = (int) $equipment->pin;
    }

    public function execute(): int
    {
        $hasNonTerminal = $this->equipment->rentals()
            ->whereIn('rental_record.order_status', [
                RentalStatus::PendingPayment->value,
                RentalStatus::Reserved->value,
                RentalStatus::Active->value,
            ])
            ->exists();

        if ($hasNonTerminal) {
            throw new InvalidRentalTransition(
                "Não é possível purgar o equipamento PIN #{$this->pin} porque possui alugueres ativos, reservados ou pendentes."
            );
        }

        $this->deletedStatusRecords = $this->equipment->statusRecords()->delete();
        $this->detachedRentals = $this->equipment->rentals()->detach();
        $this->equipment->forceDelete();

        return $this->pin;
    }

    public function adminDescription(): string
    {
        return "Purgou permanentemente o equipamento PIN {$this->pin} (removidos {$this->detachedRentals} vínculos de aluguer e {$this->deletedStatusRecords} registos de estado).";
    }
}
