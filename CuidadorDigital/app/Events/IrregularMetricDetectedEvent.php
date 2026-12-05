<?php

namespace App\Events;

use App\Models\MetricConfig;
use App\Models\MetricRecord;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class IrregularMetricDetectedEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public readonly MetricRecord $metricRecord,
        public readonly MetricConfig $metricConfig,
    ) {}
}
