<?php

namespace App\Http\Resources;

use App\Models\LocationRecord;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin LocationRecord */
class LocationRecordResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'patient_id' => $this->patient_id,
            'nucleus_id' => $this->nucleus_id,
            'recorded_at' => $this->recorded_at?->toIso8601String(),
            'location' => $this->whenLoaded('location', fn () => [
                'id' => $this->location?->id,
                'location_name' => $this->location?->location_name,
                'latitude' => $this->location?->latitude,
                'longitude' => $this->location?->longitude,
            ]),
        ];
    }
}
