<?php

namespace App\Events;

use App\Models\Medication;
use App\Models\MedicationPackage;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MedicationExpiryAlertEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public readonly Medication $medication,
        public readonly string $reason,
        public readonly ?MedicationPackage $package = null,
    ) {}
}
