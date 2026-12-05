<?php

namespace App\Http\Resources;

use App\Models\MetricRecord;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin MetricRecord */
class MetricRecordResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nucleus_id' => $this->nucleus_id,
            'patient_id' => $this->patient_id,
            'metric_config_id' => $this->metric_config_id,
            'value' => $this->value,
            'unit' => $this->unit,
            'is_irregular' => (bool) $this->is_irregular,
            'recorded_at' => $this->recorded_at?->toIso8601String(),
        ];
    }
}
