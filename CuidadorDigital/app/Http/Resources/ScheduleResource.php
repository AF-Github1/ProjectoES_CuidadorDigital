<?php

namespace App\Http\Resources;

use App\Models\Schedule;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Schedule */
class ScheduleResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nucleus_id' => $this->nucleus_id,
            'label' => $this->label,
            'times_to_take' => $this->times_to_take,
            'week_days' => $this->week_days,
            'start_date' => $this->start_date?->toDateString(),
            'end_date' => $this->end_date?->toDateString(),
            'is_active' => (bool) $this->is_active,
            'medications' => MedicationResource::collection($this->whenLoaded('medications')),
        ];
    }
}
