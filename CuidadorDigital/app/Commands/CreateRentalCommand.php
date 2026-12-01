<?php

namespace App\Commands;

use App\Commands\Contracts\Command;
use App\Enums\RentalStatus;
use App\Models\RentalRecord;
use App\Support\RentalDraft;

class CreateRentalCommand implements Command
{
    public function __construct(
        private RentalDraft $draft,
    ) {}

    public function execute(): RentalRecord
    {
        $rental = RentalRecord::create([
            'id_user' => $this->draft->client->id_user,
            'id_location' => $this->draft->destination?->id_location,
            'order_status' => RentalStatus::PendingPayment->value,
            'rental_date' => $this->draft->from->toDateString(),
            'return_date' => null,
            'max_return_date' => $this->draft->until->toDateString(),
            'price' => $this->draft->quote->total,
            'description' => $this->draft->description,
        ]);

        $rental->equipment()->attach($this->draft->equipment->pluck('pin')->all());

        return $rental->load(['equipment.specification', 'destination', 'client']);
    }
}
