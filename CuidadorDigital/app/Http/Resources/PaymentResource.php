<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PaymentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id_payment' => (int) $this->id_payment,
            'id_record' => (int) $this->id_record,
            'id_order' => $this->id_order !== null ? (int) $this->id_order : null,
            'amount' => round((float) $this->amount, 2),
            'method' => $this->method,
            'card_holder' => $this->card_holder,
            'card_last4' => $this->card_last4,
            'paid_at' => $this->paid_at?->toIso8601String(),
        ];
    }
}
