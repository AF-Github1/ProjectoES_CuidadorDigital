<?php

namespace App\Console\Commands;

use App\Enums\DoseStatus;
use App\Events\DoseDueEvent;
use App\Events\DoseMissedEvent;
use App\Events\DoseReminderEvent;
use App\Models\DoseLog;
use App\Models\Nucleus;
use App\Services\DashboardService;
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

                    $scheduleService->materializeForDate($nucleus, $now);

                    // Fetch pending doses due now, including late-night doses from the previous day crossing midnight.
                    $dueDoses = DoseLog::query()
                        ->with(['medication', 'schedule'])
                        ->where('nucleus_id', $nucleus->id)
                        ->where('status', DoseStatus::Pending)
                        ->whereBetween('scheduled_for', [$now->copy()->subDay(), $now])
                        ->orderBy('scheduled_for')
                        ->orderBy('id')
                        ->get();

                    foreach ($dueDoses as $doseLog) {
                        $this->processDueDose($doseLog, $now, $interval, $retries);
                    }
                }
            });

        return self::SUCCESS;
    }

    private function processDueDose(DoseLog $doseLog, CarbonInterface $now, int $interval, int $retries): void
    {
        if ($doseLog->reminder_count === 0) {
            $updated = DoseLog::query()
                ->whereKey($doseLog->id)
                ->where('status', DoseStatus::Pending)
                ->where('reminder_count', 0)
                ->update([
                    'reminder_count' => 1,
                    'last_reminded_at' => $now,
                ]);

            if ($updated === 1) {
                $doseLog->refresh();
                DoseDueEvent::dispatch($doseLog);
            }

            return;
        }

        if ($doseLog->last_reminded_at === null || $doseLog->last_reminded_at->copy()->addMinutes($interval)->gt($now)) {
            return;
        }

        if ($doseLog->reminder_count < $retries) {
            $attempt = $doseLog->reminder_count + 1;
            $updated = DoseLog::query()
                ->whereKey($doseLog->id)
                ->where('status', DoseStatus::Pending)
                ->where('reminder_count', $doseLog->reminder_count)
                ->update([
                    'reminder_count' => $attempt,
                    'last_reminded_at' => $now,
                ]);

            if ($updated === 1) {
                $doseLog->refresh();
                DoseReminderEvent::dispatch($doseLog, $attempt);
            }

            return;
        }

        $updated = DoseLog::query()
            ->whereKey($doseLog->id)
            ->where('status', DoseStatus::Pending)
            ->update([
                'status' => DoseStatus::Missed->value,
                'last_reminded_at' => $now,
            ]);

        if ($updated === 1) {
            $doseLog->refresh();
            DashboardService::forgetForNucleus($doseLog->nucleus_id);
            DoseMissedEvent::dispatch($doseLog);
        }
    }
}
