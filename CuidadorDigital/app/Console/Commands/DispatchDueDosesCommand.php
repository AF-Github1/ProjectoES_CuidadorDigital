<?php

namespace App\Console\Commands;

use App\Enums\DoseStatus;
use App\Events\DoseDueEvent;
use App\Events\DoseMissedEvent;
use App\Events\DoseReminderEvent;
use App\Models\DoseLog;
use App\Models\Nucleus;
use App\Services\ScheduleService;
use Carbon\CarbonInterface;
use Illuminate\Console\Command;

class DispatchDueDosesCommand extends Command
{
    protected $signature = 'doses:dispatch-due';

    protected $description = 'Materializa tomas do dia e envia alertas, lembretes repetidos e escalamento de tomas em falta.';

    public function handle(ScheduleService $scheduleService): int
    {
        $now = now();

        Nucleus::query()
            ->with('config')
            ->chunkById(100, function ($nuclei) use ($scheduleService, $now): void {
                foreach ($nuclei as $nucleus) {
                    $interval = max(1, (int) ($nucleus->config?->notification_interval_minutes ?? 10));
                    $retries = max(1, (int) ($nucleus->config?->notification_retries ?? 3));

                    $todayDoses = $scheduleService->materializeForDate($nucleus, $now);

                    foreach ($todayDoses as $doseLog) {
                        if ($doseLog->status !== DoseStatus::Pending || $doseLog->scheduled_for->gt($now)) {
                            continue;
                        }

                        $this->processDueDose($doseLog, $now, $interval, $retries);
                    }
                }
            });

        return self::SUCCESS;
    }

    private function processDueDose(DoseLog $doseLog, CarbonInterface $now, int $interval, int $retries): void
    {
        if ($doseLog->reminder_count === 0) {
            $doseLog->forceFill([
                'reminder_count' => 1,
                'last_reminded_at' => $now,
            ])->save();

            DoseDueEvent::dispatch($doseLog);

            return;
        }

        if ($doseLog->last_reminded_at === null || $doseLog->last_reminded_at->copy()->addMinutes($interval)->gt($now)) {
            return;
        }

        if ($doseLog->reminder_count < $retries) {
            $attempt = $doseLog->reminder_count + 1;
            $doseLog->forceFill([
                'reminder_count' => $attempt,
                'last_reminded_at' => $now,
            ])->save();

            DoseReminderEvent::dispatch($doseLog, $attempt);

            return;
        }

        $doseLog->forceFill([
            'status' => DoseStatus::Missed,
            'last_reminded_at' => $now,
        ])->save();

        DoseMissedEvent::dispatch($doseLog);
    }
}
