<?php

namespace App\Listeners;

use App\Enums\NotificationSeverity;
use App\Enums\NotificationType;
use App\Events\MedicationExpiryAlertEvent;
use App\Models\NucleusNotification;
use App\Services\AlertPipelineService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class HandleMedicationExpiryAlert implements ShouldQueue
{
    use InteractsWithQueue;

    public bool $deleteWhenMissingModels = true;

    public function __construct(
        private readonly AlertPipelineService $alertPipeline,
    ) {}

    public function handle(MedicationExpiryAlertEvent $event): void
    {
        $medication = $event->medication->fresh(['nucleus']);
        if ($medication === null || $medication->nucleus === null) {
            return;
        }

        $package = $event->package?->fresh();
        $isExpired = $event->reason === 'expired';
        $type = $isExpired ? NotificationType::MedicationExpired : NotificationType::MedicationOpenTooLong;

        $periodLabel = $package !== null
            ? ($package->openAlertMonths() === 3 ? '3 meses' : '1 ano')
            : $medication->openedAlertPeriodLabel();

        $pkgSuffix = $package !== null ? " ({$package->displayLabel()})" : '';

        $message = $isExpired
            ? "O medicamento {$medication->name}{$pkgSuffix} ultrapassou a data de validade."
            : "A embalagem de {$medication->name}{$pkgSuffix} está aberta há mais de {$periodLabel}.";

        $escapedMessage = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $message);

        $alreadyAlerted = NucleusNotification::query()
            ->where('nucleus_id', $medication->nucleus_id)
            ->where('event_type', $type->value)
            ->unresolved()
            ->where('message', 'like', $escapedMessage)
            ->exists();

        if ($alreadyAlerted) {
            return;
        }

        $alreadyAlertedToday = NucleusNotification::query()
            ->where('nucleus_id', $medication->nucleus_id)
            ->where('event_type', $type->value)
            ->where('message', 'like', $escapedMessage)
            ->whereDate('occurred_at', now()->toDateString())
            ->exists();

        if ($alreadyAlertedToday) {
            return;
        }

        $this->alertPipeline->recordAndDispatch(
            nucleus: $medication->nucleus,
            type: $type,
            severity: $isExpired ? NotificationSeverity::Critical : NotificationSeverity::Warning,
            message: $message,
            sendExternal: true,
        );
    }
}
