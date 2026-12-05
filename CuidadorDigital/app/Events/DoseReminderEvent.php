<?php

namespace App\Events;

use App\Models\DoseLog;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class DoseReminderEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public readonly DoseLog $doseLog,
        public readonly int $attemptNumber,
    ) {}
}
