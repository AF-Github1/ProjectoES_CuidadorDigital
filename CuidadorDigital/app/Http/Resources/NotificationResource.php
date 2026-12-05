<?php

namespace App\Http\Resources;

use App\Models\NucleusNotification;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin NucleusNotification */
class NotificationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nucleus_id' => $this->nucleus_id,
            'event_type' => $this->event_type?->value,
            'severity' => $this->severity?->value,
            'occurred_at' => $this->occurred_at?->toIso8601String(),
            'message' => $this->message,
            'status' => $this->status?->value,
            'resolved_at' => $this->resolved_at?->toIso8601String(),
            'external_delivery_failed' => (bool) $this->external_delivery_failed,
            'schedule_id' => $this->schedule_id,
            'dose_log_id' => $this->dose_log_id,
            'metric_config_id' => $this->metric_config_id,
        ];
    }
}
