<?php

namespace App\Http\Resources;

use App\Models\DoseLog;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin DoseLog */
class DoseLogResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nucleus_id' => $this->nucleus_id,
            'schedule_id' => $this->schedule_id,
            'medication_id' => $this->medication_id,
            'medication_name' => $this->whenLoaded('medication', fn () => $this->medication?->name),
            'scheduled_for' => $this->scheduled_for?->toIso8601String(),
            'status' => $this->status?->value,
            'consumed_dose' => $this->consumed_dose,
            'consumed_at' => $this->consumed_at?->toIso8601String(),
            'confirmed_by' => $this->confirmed_by,
            'reminder_count' => $this->reminder_count,
        ];
    }
}
