<?php

namespace App\Listeners;

use App\Enums\NotificationSeverity;
use App\Enums\NotificationType;
use App\Events\IrregularMetricDetectedEvent;
use App\Services\AlertPipelineService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class HandleIrregularMetricAlert implements ShouldQueue
{
    use InteractsWithQueue;

    public bool $deleteWhenMissingModels = true;

    public function __construct(
        private readonly AlertPipelineService $alertPipeline,
    ) {}

    public function handle(IrregularMetricDetectedEvent $event): void
    {
        $record = $event->metricRecord->fresh(['nucleus']);
        $config = $event->metricConfig->fresh() ?? $event->metricConfig;

        if ($record === null || $record->nucleus === null) {
            return;
        }

        $val = rtrim(rtrim(number_format($record->value, 2, '.', ''), '0'), '.');
        $min = rtrim(rtrim(number_format($config->min_limit, 2, '.', ''), '0'), '.');
        $max = rtrim(rtrim(number_format($config->max_limit, 2, '.', ''), '0'), '.');

        $this->alertPipeline->recordAndDispatch(
            nucleus: $record->nucleus,
            type: NotificationType::IrregularMetric,
            severity: NotificationSeverity::Critical,
            message: "Valor irregular de {$config->metric_type}: {$val}{$config->unit} (limite {$min}–{$max}{$config->unit}).",
            refs: ['metric_config_id' => $config->id],
            sendExternal: true,
        );
    }
}
