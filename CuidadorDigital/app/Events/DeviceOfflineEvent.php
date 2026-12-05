<?php

namespace App\Events;

use App\Models\Nucleus;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class DeviceOfflineEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public readonly Nucleus $nucleus,
    ) {}
}
