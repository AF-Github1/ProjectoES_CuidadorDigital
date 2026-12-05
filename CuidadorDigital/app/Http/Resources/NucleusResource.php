<?php

namespace App\Http\Resources;

use App\Models\Nucleus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Nucleus */
class NucleusResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $user = $request->user();
        $membership = $user ? $user->membershipFor($this->resource) : null;

        return [
            'id' => $this->id,
            'name' => $this->name,
            'patient_id' => $this->patient_id,
            'super_admin_id' => $this->super_admin_id,
            'device_status' => $this->device_status?->value,
            'last_device_heartbeat_at' => $this->last_device_heartbeat_at?->toIso8601String(),
            'config' => new NucleusConfigResource($this->whenLoaded('config')),
            'my_permission' => $membership?->permission?->value,
            'is_super_admin' => (bool) ($membership?->is_super_admin ?? false),
        ];
    }
}
