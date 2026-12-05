<?php

namespace App\Http\Resources;

use App\Models\Channel;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Channel */
class ChannelResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'channel_type' => $this->channel_type?->value,
            'label' => $this->label,
            'address' => $this->address,
            'is_active' => (bool) $this->is_active,
            'last_error' => $this->last_error,
        ];
    }
}
