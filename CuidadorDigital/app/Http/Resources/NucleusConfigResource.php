<?php

namespace App\Http\Resources;

use App\Models\NucleusConfig;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin NucleusConfig */
class NucleusConfigResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'notification_interval_minutes' => $this->notification_interval_minutes,
            'notification_retries' => $this->notification_retries,
            'device_timeout_minutes' => $this->device_timeout_minutes,
        ];
    }
}
