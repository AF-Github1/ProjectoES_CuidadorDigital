<?php

namespace App\Commands;

use App\Commands\Contracts\Command;
use App\Exceptions\EquipmentUnavailable;
use App\Models\Equipment;
use App\Models\Payment;
use App\Models\RentalRecord;
use App\Services\AvailabilityService;
use App\Support\PaymentData;

class PayRentalCommand implements Command
{
    private AvailabilityService $availability;

    public function __construct(
        private RentalRecord $rental,
        private PaymentData $paymentData,
        ?AvailabilityService $availability = null,
    ) {
        $this->availability = $availability ?? app(AvailabilityService::class);
    }

    public function execute(): Payment
    {
        // Lock the rental row inside the surrounding transaction to prevent concurrent double-payments.
        $lockedRental = RentalRecord::query()
            ->whereKey($this->rental->getKey())
            ->lockForUpdate()
            ->firstOrFail();

        $this->rental = $lockedRental;

        $state = $this->rental->state();
        if (! $state->can('pay')) {
            $state->pay(); // throws InvalidRentalTransition
        }

        $this->rental->load('equipment');
        $pins = $this->rental->equipment->pluck('pin')->map(fn ($p): int => (int) $p)->sort()->values()->all();

        // Acquire ordered row locks on involved equipment to prevent concurrent double-booking.
        if ($pins !== []) {
            Equipment::withTrashed()
                ->whereIn('pin', $pins)
                ->orderBy('pin')
                ->lockForUpdate()
                ->get();
        }

        $unavailablePins = [];
        foreach ($this->rental->equipment as $unit) {
            if ($unit->trashed() || ! $this->availability->isAvailable(
                $unit,
                $this->rental->rental_date,
                $this->rental->max_return_date,
                $this->rental->id_record
            )) {
                $unavailablePins[] = (int) $unit->pin;
            }
        }

        if ($unavailablePins !== []) {
            throw new EquipmentUnavailable($unavailablePins);
        }

        $payment = Payment::create([
            'id_record' => $this->rental->id_record,
            'id_order' => null,
            'amount' => $this->rental->price ?? 0.00,
            'method' => $this->paymentData->method,
            'card_holder' => $this->paymentData->holder,
            'card_last4' => $this->paymentData->last4(),
            'paid_at' => now(),
        ]);

        $state->pay();

        return $payment;
    }
}
