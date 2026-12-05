<?php

namespace App\Commands;

use App\Commands\Contracts\Command;
use App\Exceptions\EquipmentUnavailable;
use App\Models\Equipment;
use App\Models\Order;
use App\Models\Payment;
use App\Models\RentalRecord;
use App\Services\AvailabilityService;
use App\Services\PricingCalculator;
use App\Support\PaymentData;
use Carbon\CarbonInterface;
use InvalidArgumentException;

class ExtendRentalCommand implements Command
{
    private AvailabilityService $availability;

    private PricingCalculator $pricing;

    public function __construct(
        private RentalRecord $rental,
        private CarbonInterface $newUntil,
        private PaymentData $paymentData,
        ?AvailabilityService $availability = null,
        ?PricingCalculator $pricing = null,
    ) {
        $this->availability = $availability ?? app(AvailabilityService::class);
        $this->pricing = $pricing ?? app(PricingCalculator::class);
    }

    public function execute(): Order
    {
        // Lock the rental row inside the surrounding transaction to prevent concurrent double-extensions.
        $this->rental = RentalRecord::query()
            ->whereKey($this->rental->getKey())
            ->lockForUpdate()
            ->firstOrFail();

        $state = $this->rental->state();
        if (! $state->can('extend')) {
            $state->extend($this->newUntil, 0.0); // throws InvalidRentalTransition
        }

        $currentMax = $this->rental->max_return_date->copy()->startOfDay();
        $targetEnd = $this->newUntil->copy()->startOfDay();

        if ($targetEnd->lessThanOrEqualTo($currentMax)) {
            throw new InvalidArgumentException('A nova data de devolução deve ser posterior à data limite atual.');
        }

        $this->rental->load('equipment.specification');
        $pins = $this->rental->equipment->pluck('pin')->map(fn ($p): int => (int) $p)->sort()->values()->all();

        if ($pins !== []) {
            Equipment::withTrashed()
                ->whereIn('pin', $pins)
                ->orderBy('pin')
                ->lockForUpdate()
                ->get();
        }

        $extraFrom = $currentMax->copy()->addDay();
        $unavailablePins = [];

        foreach ($this->rental->equipment as $unit) {
            if ($unit->trashed() || ! $this->availability->isAvailable($unit, $extraFrom, $targetEnd, $this->rental->id_record)) {
                $unavailablePins[] = (int) $unit->pin;
            }
        }

        if ($unavailablePins !== []) {
            throw new EquipmentUnavailable($unavailablePins);
        }

        $quote = $this->pricing->extensionQuote($this->rental, $targetEnd);

        $order = Order::create([
            'user' => $this->rental->id_user,
            'technician' => null,
            'price' => $quote->total,
            'id_record' => $this->rental->id_record,
            'type' => 'extension',
            'support_type' => null,
            'status' => 'approved',
            'description' => "Extensão do aluguer até {$targetEnd->toDateString()} (+{$quote->days} dias).",
            'requested_return_date' => $targetEnd->toDateString(),
            'technicians_requested' => 1,
        ]);

        Payment::create([
            'id_record' => $this->rental->id_record,
            'id_order' => $order->id,
            'amount' => $quote->total,
            'method' => $this->paymentData->method,
            'card_holder' => $this->paymentData->holder,
            'card_last4' => $this->paymentData->last4(),
            'paid_at' => now(),
        ]);

        $state->extend($targetEnd, $quote->total);

        return $order;
    }
}
