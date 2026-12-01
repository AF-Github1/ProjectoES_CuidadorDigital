<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AdminResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id_admin' => (int) $this->id_admin,
            'name' => $this->name,
            'email' => $this->email,
            'permission' => $this->permission->value,
            'permission_label' => $this->permission->label(),
        ];
    }
}
