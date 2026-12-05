<?php

namespace Tests\Feature\Events;

use App\Enums\ChannelType;
use App\Enums\DoseStatus;
use App\Enums\NotificationType;
use App\Jobs\SendExternalChannelAlertJob;
use App\Models\Channel;
use App\Models\DoseLog;
use App\Models\Medication;
use App\Models\Nucleus;
use App\Models\NucleusConfig;
use App\Models\NucleusNotification;
use App\Models\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class ScheduledDoseEscalationTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_scheduled_escalation_progresses_from_due_to_reminders_to_missed_and_is_idempotent(): void
    {
        Queue::fake([SendExternalChannelAlertJob::class]);

        Carbon::setTestNow(Carbon::parse('2026-12-06 08:30:00'));

        $nucleus = Nucleus::factory()->create();
        NucleusConfig::factory()->create([
            'nucleus_id' => $nucleus->id,
            'notification_interval_minutes' => 10,
            'notification_retries' => 3,
        ]);
        Channel::factory()->create([
            'nucleus_id' => $nucleus->id,
            'channel_type' => ChannelType::Email,
            'address' => 'alertas@cuidadordigital.store',
            'is_active' => true,
        ]);

        $med = Medication::factory()->create(['nucleus_id' => $nucleus->id, 'name' => 'Ben-u-ron 1000 mg']);
        $schedule = Schedule::factory()->create([
            'nucleus_id' => $nucleus->id,
            'times_to_take' => ['08:30'],
            'week_days' => [0, 1, 2, 3, 4, 5, 6],
            'start_date' => '2026-12-06',
        ]);
        $schedule->medications()->attach($med->id, ['dose_quantity' => 1.0]);

        // 08:30 -> Dose due (attempt 1)
        $this->artisan('doses:dispatch-due')->assertExitCode(0);
        $doseLog = DoseLog::firstOrFail();
        $this->assertSame(1, $doseLog->reminder_count);
        $this->assertSame(DoseStatus::Pending, $doseLog->status);
        $this->assertSame(1, NucleusNotification::where('event_type', NotificationType::DoseDue->value)->count());

        // Re-running in the same minute must be strictly idempotent
        $this->artisan('doses:dispatch-due')->assertExitCode(0);
        $this->assertSame(1, $doseLog->fresh()->reminder_count);
        $this->assertSame(1, NucleusNotification::where('event_type', NotificationType::DoseDue->value)->count());

        // 08:40 -> Reminder attempt 2
        Carbon::setTestNow(Carbon::parse('2026-12-06 08:40:00'));
        $this->artisan('doses:dispatch-due')->assertExitCode(0);
        $this->assertSame(2, $doseLog->fresh()->reminder_count);
        $this->assertSame(1, NucleusNotification::where('event_type', NotificationType::DoseReminder->value)->count());

        // 08:50 -> Reminder attempt 3
        Carbon::setTestNow(Carbon::parse('2026-12-06 08:50:00'));
        $this->artisan('doses:dispatch-due')->assertExitCode(0);
        $this->assertSame(3, $doseLog->fresh()->reminder_count);
        $this->assertSame(DoseStatus::Pending, $doseLog->fresh()->status);

        // 09:00 -> Exhausted retries -> Missed + critical notification + external channel job
        Carbon::setTestNow(Carbon::parse('2026-12-06 09:00:00'));
        $this->artisan('doses:dispatch-due')->assertExitCode(0);
        $this->assertSame(DoseStatus::Missed, $doseLog->fresh()->status);
        $this->assertSame(1, NucleusNotification::where('event_type', NotificationType::DoseMissed->value)->count());

        Queue::assertPushed(SendExternalChannelAlertJob::class, 1);
    }
}
