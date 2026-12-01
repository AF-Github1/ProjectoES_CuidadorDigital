<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SpecificationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'cat_code' => (int) $this->cat_code,
            'name' => $this->name,
            'brand' => $this->brand,
            'weight' => (float) $this->weight,
            'dimension' => $this->dimension,
            'consumption_type' => $this->consumption_type,
            'time_price' => round((float) $this->time_price, 2),
            'description' => $this->description,
            'equipment_count' => $this->whenCounted('equipment'),
        ];
    }
}
