<?php

namespace App\Listeners;

use App\Enums\NotificationSeverity;
use App\Enums\NotificationType;
use App\Events\DoseConfirmedEvent;
use App\Events\DoseDueEvent;
use App\Events\DoseMissedEvent;
use App\Events\DoseReminderEvent;
use App\Models\NucleusNotification;
use App\Services\AlertPipelineService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Str;

class HandleDoseLifecycleAlerts implements ShouldQueue
{
    use InteractsWithQueue;

    public bool $deleteWhenMissingModels = true;

    public function __construct(
        private readonly AlertPipelineService $alertPipeline,
    ) {}

    public function handle(DoseDueEvent|DoseReminderEvent|DoseMissedEvent|DoseConfirmedEvent $event): void
    {
        $doseLog = $event->doseLog->fresh(['nucleus.patient', 'medication']);
        if ($doseLog === null || $doseLog->nucleus === null || $doseLog->medication === null) {
            return;
        }

        $nucleus = $doseLog->nucleus;
        $medicationName = $doseLog->medication->name;
        $time = $doseLog->scheduled_for->format('H:i');
        $patientName = $nucleus->patient ? Str::before($nucleus->patient->name, ' ') : 'O utente';

        if ($event instanceof DoseConfirmedEvent) {
            $existing = NucleusNotification::query()
                ->where('dose_log_id', $doseLog->id)
                ->where('event_type', NotificationType::DoseConfirmed->value)
                ->latest('id')
                ->first();

            if ($existing !== null) {
                $this->alertPipeline->broadcastNotification($existing);

                return;
            }

            $this->alertPipeline->recordAndDispatch(
                nucleus: $nucleus,
                type: NotificationType::DoseConfirmed,
                severity: NotificationSeverity::Info,
                message: "{$patientName} tomou {$medicationName} das {$time}.",
                refs: ['schedule_id' => $doseLog->schedule_id, 'dose_log_id' => $doseLog->id],
                sendExternal: false,
            );

            return;
        }

        if ($event instanceof DoseDueEvent) {
            $this->alertPipeline->recordAndDispatch(
                nucleus: $nucleus,
                type: NotificationType::DoseDue,
                severity: NotificationSeverity::Info,
                message: "Hora da medicação: {$medicationName} às {$time}.",
                refs: ['schedule_id' => $doseLog->schedule_id, 'dose_log_id' => $doseLog->id],
                sendExternal: false,
            );

            return;
        }

        if ($event instanceof DoseReminderEvent) {
            $this->alertPipeline->recordAndDispatch(
                nucleus: $nucleus,
                type: NotificationType::DoseReminder,
                severity: NotificationSeverity::Warning,
                message: "Lembrete {$event->attemptNumber}: {$medicationName} das {$time} ainda por confirmar.",
                refs: ['schedule_id' => $doseLog->schedule_id, 'dose_log_id' => $doseLog->id],
                sendExternal: false,
            );

            return;
        }

        $this->alertPipeline->recordAndDispatch(
            nucleus: $nucleus,
            type: NotificationType::DoseMissed,
            severity: NotificationSeverity::Critical,
            message: "{$patientName} não confirmou a toma de {$medicationName} das {$time}.",
            refs: ['schedule_id' => $doseLog->schedule_id, 'dose_log_id' => $doseLog->id],
            sendExternal: true,
        );
    }
}
