<?php

namespace Tests\Feature\Commands;

use App\Commands\CommandInvoker;
use App\Commands\DeliverRentalCommand;
use App\Enums\RentalStatus;
use App\Exceptions\InvalidRentalTransition;
use App\Models\Admin;
use App\Models\RentalRecord;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeliverRentalCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_delivers_reserved_rental_and_logs_admin_action(): void
    {
        $admin = Admin::factory()->partial()->create();
        $rental = RentalRecord::factory()->reserved()->create();

        $updated = app(CommandInvoker::class)->run(new DeliverRentalCommand($rental), $admin);

        $this->assertSame(RentalStatus::Active, $updated->order_status);
        $this->assertDatabaseCount('admin_action_history', 1);
    }

    public function test_deliver_pending_payment_rental_throws_invalid_transition(): void
    {
        $admin = Admin::factory()->partial()->create();
        $rental = RentalRecord::factory()->pendingPayment()->create();

        $this->expectException(InvalidRentalTransition::class);

        app(CommandInvoker::class)->run(new DeliverRentalCommand($rental), $admin);
    }
}
