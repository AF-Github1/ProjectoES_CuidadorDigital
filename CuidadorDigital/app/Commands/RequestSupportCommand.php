<?php

namespace App\Commands;

use App\Commands\Contracts\Command;
use App\Enums\RentalStatus;
use App\Exceptions\InvalidRentalTransition;
use App\Models\Order;
use App\Models\RentalRecord;
use App\Models\Technician;
use App\Support\Geo;

class RequestSupportCommand implements Command
{
    private int $technicians;

    public function __construct(
        private RentalRecord $rental,
        private string $description,
        int $technicians = 1,
        private string $supportType = 'avaria',
    ) {
        $this->technicians = max(1, min(3, $technicians));
    }

    public function execute(): Order
    {
        if (! in_array($this->rental->order_status, [RentalStatus::Reserved, RentalStatus::Active], true)) {
            throw new InvalidRentalTransition(
                'Só é possível pedir assistência técnica para alugueres reservados ou ativos.'
            );
        }

        $this->rental->loadMissing('destination');
        $destination = $this->rental->destination;

        $available = Technician::available()->with('baseLocation')->get();

        if ($destination !== null) {
            $destLat = (float) $destination->latitude;
            $destLng = (float) $destination->longitude;

            $available = $available->sortBy(function (Technician $tech) use ($destLat, $destLng): float {
                if ($tech->baseLocation === null) {
                    return PHP_FLOAT_MAX;
                }

                return Geo::haversineKm(
                    (float) $tech->baseLocation->latitude,
                    (float) $tech->baseLocation->longitude,
                    $destLat,
                    $destLng
                );
            })->values();
        }

        $assigned = $available->take($this->technicians)->values();
        $lead = $assigned->first();

        $order = Order::create([
            'user' => $this->rental->id_user,
            'technician' => $lead?->id_technician,
            'price' => (float) config('rentals.support_price', 0.00),
            'id_record' => $this->rental->id_record,
            'type' => 'support',
            'support_type' => $this->supportType,
            'status' => $assigned->isNotEmpty() ? 'approved' : 'pending',
            'description' => $this->description,
            'requested_return_date' => null,
            'technicians_requested' => $this->technicians,
        ]);

        if ($assigned->isNotEmpty()) {
            $order->technicians()->attach($assigned->pluck('id_technician')->all());
        }

        return $order->load(['leadTechnician', 'technicians']);
    }
}
