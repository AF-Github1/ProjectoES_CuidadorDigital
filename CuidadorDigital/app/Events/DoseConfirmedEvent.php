<?php

namespace App\Events;

use App\Models\DoseLog;
use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class DoseConfirmedEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public readonly DoseLog $doseLog,
        public readonly User $confirmedBy,
    ) {}
}
