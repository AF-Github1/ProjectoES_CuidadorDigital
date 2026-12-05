<?php

namespace Tests\Unit\Services;

use App\Models\DoseLog;
use App\Models\Medication;
use App\Models\Nucleus;
use App\Models\Schedule;
use App\Services\ScheduleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ScheduleGeneratorUnitTest extends TestCase
{
    use RefreshDatabase;

    public function test_materialize_for_date_respects_weekdays_date_bounds_multiple_times_and_idempotency(): void
    {
        $service = app(ScheduleService::class);
        $nucleus = Nucleus::factory()->create();
        $med = Medication::factory()->create(['nucleus_id' => $nucleus->id]);

        // Monday 2026-12-07 has dayOfWeek = 1
        $monday = Carbon::parse('2026-12-07');
        $tuesday = Carbon::parse('2026-12-08');
        $beforeStart = Carbon::parse('2026-12-06');
        $afterEnd = Carbon::parse('2026-12-15');

        $schedule = Schedule::factory()->create([
            'nucleus_id' => $nucleus->id,
            'times_to_take' => ['08:30', '20:30'],
            'week_days' => [1, 3, 5],
            'start_date' => '2026-12-07',
            'end_date' => '2026-12-14',
            'is_active' => true,
        ]);
        $schedule->medications()->attach($med->id, ['dose_quantity' => 1.0]);

        // Before start_date -> 0
        $this->assertCount(0, $service->materializeForDate($nucleus, $beforeStart));

        // Tuesday (day 2, not in [1,3,5]) -> 0
        $this->assertCount(0, $service->materializeForDate($nucleus, $tuesday));

        // After end_date -> 0
        $this->assertCount(0, $service->materializeForDate($nucleus, $afterEnd));

        // Monday (day 1, inside bounds) -> 2 occurrences (08:30 and 20:30)
        $firstRun = $service->materializeForDate($nucleus, $monday);
        $this->assertCount(2, $firstRun);
        $this->assertSame('08:30', $firstRun[0]->scheduled_for->format('H:i'));
        $this->assertSame('20:30', $firstRun[1]->scheduled_for->format('H:i'));

        // Re-running materialization must be strictly idempotent
        $secondRun = $service->materializeForDate($nucleus, $monday);
        $this->assertCount(2, $secondRun);
        $this->assertSame(2, DoseLog::count());
    }
}
