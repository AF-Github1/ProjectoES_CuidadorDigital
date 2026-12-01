<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CategoryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id_category' => (int) $this->id_category,
            'name' => $this->name,
            'description' => $this->description,
            'equipment_count' => $this->whenCounted('equipment'),
        ];
    }
}
