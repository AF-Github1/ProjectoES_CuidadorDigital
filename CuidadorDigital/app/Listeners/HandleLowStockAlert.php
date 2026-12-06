<?php

namespace App\Listeners;

use App\Enums\NotificationSeverity;
use App\Enums\NotificationType;
use App\Events\LowStockDetectedEvent;
use App\Events\OutOfStockDetectedEvent;
use App\Models\NucleusNotification;
use App\Services\AlertPipelineService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class HandleLowStockAlert implements ShouldQueue
{
    use InteractsWithQueue;

    public bool $deleteWhenMissingModels = true;

    public function __construct(
        private readonly AlertPipelineService $alertPipeline,
    ) {}

    public function handle(LowStockDetectedEvent|OutOfStockDetectedEvent $event): void
    {
        $medication = $event->medication->fresh(['nucleus']);
        if ($medication === null || $medication->nucleus === null) {
            return;
        }

        $isOut = $event instanceof OutOfStockDetectedEvent;
        $type = $isOut ? NotificationType::OutOfStock : NotificationType::LowStock;

        $escapedName = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $medication->name);
        $expectedPrefix = $isOut
            ? "Sem stock disponível para {$escapedName}."
            : "Stock baixo para {$escapedName} (%";

        $recentlyAlerted = NucleusNotification::query()
            ->where('nucleus_id', $medication->nucleus_id)
            ->where('event_type', $type->value)
            ->unresolved()
            ->where('message', 'like', $expectedPrefix)
            ->where('occurred_at', '>=', now()->subHours(12))
            ->exists();

        if ($recentlyAlerted) {
            return;
        }

        $remaining = rtrim(rtrim(number_format($medication->total_quantity, 2, '.', ''), '0'), '.');
        $message = $isOut
            ? "Sem stock disponível para {$medication->name}."
            : "Stock baixo para {$medication->name} ({$remaining} {$medication->unit_type} restantes).";

        $this->alertPipeline->recordAndDispatch(
            nucleus: $medication->nucleus,
            type: $type,
            severity: $isOut ? NotificationSeverity::Critical : NotificationSeverity::Warning,
            message: $message,
            sendExternal: true,
        );
    }
}
