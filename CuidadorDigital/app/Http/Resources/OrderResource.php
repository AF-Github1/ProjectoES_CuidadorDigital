<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => (int) $this->id,
            'id_record' => (int) $this->id_record,
            'user' => (int) $this->user,
            'type' => $this->type,
            'support_type' => $this->support_type,
            'status' => $this->status,
            'price' => round((float) $this->price, 2),
            'description' => $this->description,
            'requested_return_date' => $this->requested_return_date?->toDateString(),
            'technicians_requested' => (int) $this->technicians_requested,
            'lead_technician' => new TechnicianResource($this->whenLoaded('leadTechnician')),
            'technicians' => TechnicianResource::collection($this->whenLoaded('technicians')),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
