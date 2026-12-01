<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StatusRecordResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id_status_record' => (int) $this->id_status_record,
            'pin' => (int) $this->pin,
            'status' => $this->status,
            'start_date' => $this->start_date?->toIso8601String(),
            'end_date' => $this->end_date?->toIso8601String(),
            'reason' => $this->reason,
            'equipment' => new EquipmentResource($this->whenLoaded('equipment')),
        ];
    }
}
