<?php

namespace App\Http\Resources;

use App\Models\InviteLink;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin InviteLink */
class InviteLinkResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'token' => $this->token,
            'code' => $this->code,
            'url' => route('invites.show', ['token' => $this->token]),
            'permission' => $this->permission?->value,
            'expires_at' => $this->expires_at?->toIso8601String(),
            'used_at' => $this->used_at?->toIso8601String(),
            'is_valid' => $this->isValid(),
        ];
    }
}
