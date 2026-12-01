<?php

namespace Tests\Feature\Commands;

use App\Commands\CommandInvoker;
use App\Commands\ReturnRentalCommand;
use App\Enums\RentalStatus;
use App\Exceptions\InvalidRentalTransition;
use App\Models\Admin;
use App\Models\RentalRecord;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReturnRentalCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_returns_active_rental_sets_return_date_and_logs_for_admin_only(): void
    {
        $admin = Admin::factory()->partial()->create();
        $rental = RentalRecord::factory()->active()->create();
        $date = Carbon::parse('2026-11-30');

        $returned = app(CommandInvoker::class)->run(new ReturnRentalCommand($rental, $date), $admin);

        $this->assertSame(RentalStatus::Returned, $returned->order_status);
        $this->assertSame('2026-11-30', $returned->return_date->toDateString());
        $this->assertDatabaseCount('admin_action_history', 1);
    }

    public function test_return_on_reserved_rental_throws_invalid_transition(): void
    {
        $rental = RentalRecord::factory()->reserved()->create();

        $this->expectException(InvalidRentalTransition::class);

        app(CommandInvoker::class)->run(new ReturnRentalCommand($rental, now()));
    }
}
