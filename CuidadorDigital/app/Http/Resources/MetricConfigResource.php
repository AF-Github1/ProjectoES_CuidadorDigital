<?php

namespace App\Http\Resources;

use App\Models\MetricConfig;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin MetricConfig */
class MetricConfigResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nucleus_id' => $this->nucleus_id,
            'metric_type' => $this->metric_type,
            'webhook_source' => $this->webhook_source,
            'unit' => $this->unit,
            'min_limit' => $this->min_limit,
            'max_limit' => $this->max_limit,
            'is_active' => (bool) $this->is_active,
        ];
    }
}
