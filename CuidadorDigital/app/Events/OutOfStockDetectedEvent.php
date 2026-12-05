<?php

namespace App\Events;

use App\Models\Medication;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class OutOfStockDetectedEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public readonly Medication $medication,
    ) {}
}
