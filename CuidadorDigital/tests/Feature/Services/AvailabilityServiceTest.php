<?php

namespace Tests\Feature\Services;

use App\Enums\RentalStatus;
use App\Models\Equipment;
use App\Models\RentalRecord;
use App\Models\StatusRecord;
use App\Services\AvailabilityService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AvailabilityServiceTest extends TestCase
{
    use RefreshDatabase;

    private AvailabilityService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new AvailabilityService;
    }

    public function test_free_equipment_is_available(): void
    {
        $equipment = Equipment::factory()->create();

        $this->assertTrue(
            $this->service->isAvailable($equipment, Carbon::parse('2026-09-01'), Carbon::parse('2026-09-05'))
        );
    }

    public function test_reserved_and_active_overlapping_rentals_block_equipment(): void
    {
        $reservedUnit = Equipment::factory()->create();
        $reservedRental = RentalRecord::factory()->create([
            'order_status' => RentalStatus::Reserved->value,
            'rental_date' => '2026-09-10',
            'max_return_date' => '2026-09-15',
        ]);
        $reservedRental->equipment()->attach([$reservedUnit->pin]);

        $activeUnit = Equipment::factory()->create();
        $activeRental = RentalRecord::factory()->create([
            'order_status' => RentalStatus::Active->value,
            'rental_date' => '2026-09-10',
            'max_return_date' => '2026-09-15',
        ]);
        $activeRental->equipment()->attach([$activeUnit->pin]);

        $this->assertFalse(
            $this->service->isAvailable($reservedUnit, Carbon::parse('2026-09-12'), Carbon::parse('2026-09-18'))
        );
        $this->assertFalse(
            $this->service->isAvailable($activeUnit, Carbon::parse('2026-09-08'), Carbon::parse('2026-09-12'))
        );
    }

    public function test_pending_cancelled_and_returned_rentals_do_not_block(): void
    {
        $equipment = Equipment::factory()->create();

        foreach ([RentalStatus::PendingPayment, RentalStatus::Cancelled, RentalStatus::Returned] as $status) {
            $rental = RentalRecord::factory()->create([
                'order_status' => $status->value,
                'rental_date' => '2026-09-10',
                'max_return_date' => '2026-09-15',
                'return_date' => $status === RentalStatus::Returned ? '2026-09-15' : null,
            ]);
            $rental->equipment()->attach([$equipment->pin]);
        }

        $this->assertTrue(
            $this->service->isAvailable($equipment, Carbon::parse('2026-09-10'), Carbon::parse('2026-09-15'))
        );
    }

    public function test_open_status_record_blocks_and_closed_past_status_record_does_not(): void
    {
        $openBlocked = Equipment::factory()->create();
        StatusRecord::factory()->create([
            'pin' => $openBlocked->pin,
            'status' => 'maintenance',
            'start_date' => '2026-09-01 08:00:00',
            'end_date' => null,
        ]);

        $closedPast = Equipment::factory()->create();
        StatusRecord::factory()->create([
            'pin' => $closedPast->pin,
            'status' => 'maintenance',
            'start_date' => '2026-08-01 08:00:00',
            'end_date' => '2026-08-05 18:00:00',
        ]);

        $this->assertFalse(
            $this->service->isAvailable($openBlocked, Carbon::parse('2026-09-10'), Carbon::parse('2026-09-12'))
        );
        $this->assertTrue(
            $this->service->isAvailable($closedPast, Carbon::parse('2026-09-10'), Carbon::parse('2026-09-12'))
        );
    }

    public function test_touching_boundary_days_count_as_overlap(): void
    {
        $equipment = Equipment::factory()->create();
        $rental = RentalRecord::factory()->create([
            'order_status' => RentalStatus::Reserved->value,
            'rental_date' => '2026-09-10',
            'max_return_date' => '2026-09-15',
        ]);
        $rental->equipment()->attach([$equipment->pin]);

        // Touching start (ends on 2026-09-10)
        $this->assertFalse(
            $this->service->isAvailable($equipment, Carbon::parse('2026-09-05'), Carbon::parse('2026-09-10'))
        );
        // Touching end (starts on 2026-09-15)
        $this->assertFalse(
            $this->service->isAvailable($equipment, Carbon::parse('2026-09-15'), Carbon::parse('2026-09-20'))
        );
        // Strictly outside
        $this->assertTrue(
            $this->service->isAvailable($equipment, Carbon::parse('2026-09-01'), Carbon::parse('2026-09-09'))
        );
        $this->assertTrue(
            $this->service->isAvailable($equipment, Carbon::parse('2026-09-16'), Carbon::parse('2026-09-20'))
        );
    }

    public function test_ignore_record_id_allows_extension_checks_for_same_rental(): void
    {
        $equipment = Equipment::factory()->create();
        $rental = RentalRecord::factory()->create([
            'order_status' => RentalStatus::Active->value,
            'rental_date' => '2026-09-10',
            'max_return_date' => '2026-09-15',
        ]);
        $rental->equipment()->attach([$equipment->pin]);

        $this->assertFalse(
            $this->service->isAvailable($equipment, Carbon::parse('2026-09-15'), Carbon::parse('2026-09-20'))
        );
        $this->assertTrue(
            $this->service->isAvailable($equipment, Carbon::parse('2026-09-15'), Carbon::parse('2026-09-20'), $rental->id_record)
        );
    }

    public function test_unavailable_pins_matches_is_available(): void
    {
        $free = Equipment::factory()->create();
        $rented = Equipment::factory()->create();
        $inMaintenance = Equipment::factory()->create();

        $rental = RentalRecord::factory()->create([
            'order_status' => RentalStatus::Reserved->value,
            'rental_date' => '2026-10-05',
            'max_return_date' => '2026-10-10',
        ]);
        $rental->equipment()->attach([$rented->pin]);

        StatusRecord::factory()->create([
            'pin' => $inMaintenance->pin,
            'start_date' => '2026-10-01 00:00:00',
            'end_date' => null,
        ]);

        $from = Carbon::parse('2026-10-06');
        $until = Carbon::parse('2026-10-08');
        $unavailable = $this->service->unavailablePins($from, $until);

        foreach ([$free, $rented, $inMaintenance] as $unit) {
            $this->assertSame(
                ! $this->service->isAvailable($unit, $from, $until),
                $unavailable->contains($unit->pin)
            );
        }
    }

    public function test_current_status_returns_available_rented_and_maintenance(): void
    {
        $free = Equipment::factory()->create();

        $rented = Equipment::factory()->create();
        $activeRental = RentalRecord::factory()->active()->create();
        $activeRental->equipment()->attach([$rented->pin]);

        $maintenance = Equipment::factory()->create();
        StatusRecord::factory()->open()->create(['pin' => $maintenance->pin]);

        $this->assertSame('available', $this->service->currentStatus($free));
        $this->assertSame('Disponível', $this->service->currentStatusLabel($free));

        $this->assertSame('rented', $this->service->currentStatus($rented));
        $this->assertSame('Alugado', $this->service->currentStatusLabel($rented));

        $this->assertSame('maintenance', $this->service->currentStatus($maintenance));
        $this->assertSame('Em manutenção', $this->service->currentStatusLabel($maintenance));
    }

    public function test_overdue_active_rental_still_blocks_future_bookings_and_reports_rented(): void
    {
        $unit = Equipment::factory()->create();
        $overdue = RentalRecord::factory()->create([
            'order_status' => RentalStatus::Active->value,
            'rental_date' => today()->subDays(10)->toDateString(),
            'max_return_date' => today()->subDays(2)->toDateString(),
            'return_date' => null,
        ]);
        $overdue->equipment()->attach([$unit->pin]);

        $this->assertFalse(
            $this->service->isAvailable($unit, today(), today()->addDays(3))
        );
        $this->assertTrue(
            $this->service->unavailablePins(today()->addDay(), today()->addDays(4))->contains($unit->pin)
        );
        $this->assertSame('rented', $this->service->currentStatus($unit));
    }
}
