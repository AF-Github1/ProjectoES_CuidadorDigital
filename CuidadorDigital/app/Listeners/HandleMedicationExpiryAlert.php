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

        $isExpired = $event->reason === 'expired';
        $type = $isExpired ? NotificationType::MedicationExpired : NotificationType::MedicationOpenTooLong;

        $escapedName = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $medication->name);
        $expectedMessage = $isExpired
            ? "O medicamento {$escapedName} ultrapassou a data de validade."
            : "A embalagem de {$escapedName} está aberta há mais de 1 ano.";

        $alreadyAlerted = NucleusNotification::query()
            ->where('nucleus_id', $medication->nucleus_id)
            ->where('event_type', $type->value)
            ->unresolved()
            ->where('message', 'like', $expectedMessage)
            ->exists();

        if ($alreadyAlerted) {
            return;
        }

        $alreadyAlertedToday = NucleusNotification::query()
            ->where('nucleus_id', $medication->nucleus_id)
            ->where('event_type', $type->value)
            ->where('message', 'like', $expectedMessage)
            ->whereDate('occurred_at', now()->toDateString())
            ->exists();

        if ($alreadyAlertedToday) {
            return;
        }

        $message = $isExpired
            ? "O medicamento {$medication->name} ultrapassou a data de validade."
            : "A embalagem de {$medication->name} está aberta há mais de 1 ano.";

        $this->alertPipeline->recordAndDispatch(
            nucleus: $medication->nucleus,
            type: $type,
            severity: $isExpired ? NotificationSeverity::Critical : NotificationSeverity::Warning,
            message: $message,
            sendExternal: true,
        );
    }
}
