<?php

namespace App\Http\Resources;

use App\Models\Medication;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Medication */
class MedicationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nucleus_id' => $this->nucleus_id,
            'name' => $this->name,
            'dosage_quantity' => $this->dosage_quantity,
            'unit_type' => $this->unit_type,
            'total_quantity' => $this->total_quantity,
            'min_quantity' => $this->min_quantity,
            'status' => $this->status?->value,
            'expiry_date' => $this->expiry_date?->toDateString(),
            'added_date' => $this->added_date?->toDateString(),
            'opened_at' => $this->opened_at?->toDateString(),
            'description' => $this->description,
            'is_open_too_long' => $this->isOpenTooLong(),
        ];
    }
}
