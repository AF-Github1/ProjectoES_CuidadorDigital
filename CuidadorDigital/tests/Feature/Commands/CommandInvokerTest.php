<?php

namespace Tests\Feature\Commands;

use App\Commands\CancelRentalCommand;
use App\Commands\CommandInvoker;
use App\Commands\Contracts\Command;
use App\Commands\Contracts\DescribesAdminAction;
use App\Models\Admin;
use App\Models\AdminActionHistory;
use App\Models\Category;
use App\Models\RentalRecord;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class CommandInvokerTest extends TestCase
{
    use RefreshDatabase;

    public function test_logs_admin_action_when_admin_actor_is_provided(): void
    {
        $invoker = app(CommandInvoker::class);
        $admin = Admin::factory()->full()->create();
        $rental = RentalRecord::factory()->reserved()->create();

        $invoker->run(new CancelRentalCommand($rental), $admin);

        $this->assertDatabaseCount('admin_action_history', 1);
        $log = AdminActionHistory::first();
        $this->assertEquals($admin->id_admin, $log->id_admin);
        $this->assertStringContainsString("#{$rental->id_record}", $log->description);
    }

    public function test_does_not_log_when_no_admin_actor_is_provided(): void
    {
        $invoker = app(CommandInvoker::class);
        $rental = RentalRecord::factory()->reserved()->create();

        $invoker->run(new CancelRentalCommand($rental));

        $this->assertDatabaseCount('admin_action_history', 0);
    }

    public function test_rolls_back_transaction_and_writes_no_log_on_exception(): void
    {
        $invoker = app(CommandInvoker::class);
        $admin = Admin::factory()->full()->create();

        $failingCommand = new class implements Command, DescribesAdminAction
        {
            public function execute(): mixed
            {
                Category::create(['name' => 'Categoria Temporária Rollback']);

                throw new RuntimeException('Falha simulada');
            }

            public function adminDescription(): string
            {
                return 'Nunca deve ser registado.';
            }
        };

        try {
            $invoker->run($failingCommand, $admin);
            $this->fail('Expected RuntimeException was not thrown.');
        } catch (RuntimeException $e) {
            $this->assertSame('Falha simulada', $e->getMessage());
        }

        $this->assertDatabaseMissing('category', ['name' => 'Categoria Temporária Rollback']);
        $this->assertDatabaseCount('admin_action_history', 0);
    }
}
