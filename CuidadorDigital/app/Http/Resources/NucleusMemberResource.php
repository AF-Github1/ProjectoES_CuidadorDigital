<?php

namespace App\Http\Resources;

use App\Models\NucleusMember;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin NucleusMember */
class NucleusMemberResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'permission' => $this->permission?->value,
            'is_super_admin' => (bool) $this->is_super_admin,
            'permission_label' => $this->permissionLabel(),
            'user' => new UserResource($this->whenLoaded('user')),
        ];
    }
}
