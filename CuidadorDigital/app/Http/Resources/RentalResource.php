<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RentalResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id_record' => (int) $this->id_record,
            'id_user' => (int) $this->id_user,
            'id_location' => $this->id_location !== null ? (int) $this->id_location : null,
            'status' => $this->order_status->value,
            'status_label' => $this->order_status->label(),
            'rental_date' => $this->rental_date?->toDateString(),
            'max_return_date' => $this->max_return_date?->toDateString(),
            'return_date' => $this->return_date?->toDateString(),
            'days' => $this->rental_date && $this->max_return_date ? $this->days() : 0,
            'price' => $this->price !== null ? round((float) $this->price, 2) : null,
            'description' => $this->description,
            'is_overdue' => $this->isOverdue(),
            'client' => new ClientResource($this->whenLoaded('client')),
            'destination' => new LocationResource($this->whenLoaded('destination')),
            'equipment' => EquipmentResource::collection($this->whenLoaded('equipment')),
            'payments' => PaymentResource::collection($this->whenLoaded('payments')),
            'orders' => OrderResource::collection($this->whenLoaded('orders')),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
