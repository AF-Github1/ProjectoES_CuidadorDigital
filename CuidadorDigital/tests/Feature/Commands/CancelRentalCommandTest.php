<?php

namespace Tests\Feature\Commands;

use App\Commands\CancelRentalCommand;
use App\Commands\CommandInvoker;
use App\Enums\RentalStatus;
use App\Exceptions\InvalidRentalTransition;
use App\Models\Admin;
use App\Models\RentalRecord;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CancelRentalCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_cancels_reserved_rental_and_logs_when_admin_runs_it(): void
    {
        $admin = Admin::factory()->full()->create();
        $rental = RentalRecord::factory()->reserved()->create();

        $updated = app(CommandInvoker::class)->run(new CancelRentalCommand($rental), $admin);

        $this->assertSame(RentalStatus::Cancelled, $updated->order_status);
        $this->assertDatabaseCount('admin_action_history', 1);
    }

    public function test_cancel_active_rental_throws_invalid_transition(): void
    {
        $rental = RentalRecord::factory()->active()->create();

        $this->expectException(InvalidRentalTransition::class);

        app(CommandInvoker::class)->run(new CancelRentalCommand($rental));
    }
}
