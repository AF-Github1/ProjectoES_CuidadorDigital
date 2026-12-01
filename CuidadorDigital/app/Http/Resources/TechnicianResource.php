<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TechnicianResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id_technician' => (int) $this->id_technician,
            'name' => $this->name,
            'phone' => $this->phone,
            'status' => (int) $this->status,
            'available' => (int) $this->status === 1,
            'base_location' => new LocationResource($this->whenLoaded('baseLocation')),
        ];
    }
}
