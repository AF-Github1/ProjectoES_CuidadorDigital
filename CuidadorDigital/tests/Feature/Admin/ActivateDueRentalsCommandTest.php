<?php

namespace Tests\Feature\Admin;

use App\Enums\RentalStatus;
use App\Models\AdminActionHistory;
use App\Models\RentalRecord;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ActivateDueRentalsCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_activates_only_due_reserved_rentals_without_admin_log(): void
    {
        $dueToday = RentalRecord::factory()->create([
            'order_status' => RentalStatus::Reserved,
            'rental_date' => today()->toDateString(),
            'max_return_date' => today()->addDays(4)->toDateString(),
        ]);

        $duePast = RentalRecord::factory()->create([
            'order_status' => RentalStatus::Reserved,
            'rental_date' => today()->subDays(2)->toDateString(),
            'max_return_date' => today()->addDays(2)->toDateString(),
        ]);

        $futureReserved = RentalRecord::factory()->create([
            'order_status' => RentalStatus::Reserved,
            'rental_date' => today()->addDays(3)->toDateString(),
            'max_return_date' => today()->addDays(6)->toDateString(),
        ]);

        $duePending = RentalRecord::factory()->create([
            'order_status' => RentalStatus::PendingPayment,
            'rental_date' => today()->toDateString(),
            'max_return_date' => today()->addDays(3)->toDateString(),
        ]);

        $this->artisan('rentals:activate-due')->assertExitCode(0);

        $this->assertSame(RentalStatus::Active, $dueToday->fresh()->order_status);
        $this->assertSame(RentalStatus::Active, $duePast->fresh()->order_status);
        $this->assertSame(RentalStatus::Reserved, $futureReserved->fresh()->order_status);
        $this->assertSame(RentalStatus::PendingPayment, $duePending->fresh()->order_status);

        // System actor writes no admin audit log
        $this->assertSame(0, AdminActionHistory::count());
    }
}
