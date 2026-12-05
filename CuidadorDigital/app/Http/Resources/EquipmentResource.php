<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EquipmentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'pin' => (int) $this->pin,
            'cat_code' => (int) $this->cat_code,
            'id_category' => (int) $this->id_category,
            'id_location' => (int) $this->id_location,
            'name' => $this->name,
            'daily_price' => round((float) $this->daily_price, 2),
            'acquired_date' => $this->acquired_date?->toDateString(),
            'deleted_at' => $this->deleted_at?->toIso8601String(),
            'description' => $this->description,
            'specification' => new SpecificationResource($this->whenLoaded('specification')),
            'category' => new CategoryResource($this->whenLoaded('category')),
            'location' => new LocationResource($this->whenLoaded('location')),
        ];
    }
}
