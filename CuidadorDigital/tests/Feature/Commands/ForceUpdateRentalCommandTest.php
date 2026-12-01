<?php

namespace Tests\Feature\Commands;

use App\Commands\CommandInvoker;
use App\Commands\ForceUpdateRentalCommand;
use App\Enums\RentalStatus;
use App\Models\Admin;
use App\Models\AdminActionHistory;
use App\Models\RentalRecord;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ForceUpdateRentalCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_bypasses_state_machine_and_logs_before_after_diff_with_reason(): void
    {
        $admin = Admin::factory()->full()->create();
        $rental = RentalRecord::factory()->returned()->create([
            'price' => 400.00,
        ]);

        // Returned -> Cancelled is forbidden by State machine, but ForceUpdate bypasses it
        $updated = app(CommandInvoker::class)->run(
            new ForceUpdateRentalCommand(
                $rental,
                [
                    'order_status' => RentalStatus::Cancelled->value,
                    'price' => 0.00,
                ],
                'Erro de faturação reportado pelo cliente'
            ),
            $admin
        );

        $this->assertSame(RentalStatus::Cancelled, $updated->order_status);
        $this->assertSame(0.00, (float) $updated->price);

        $log = AdminActionHistory::first();
        $this->assertNotNull($log);
        $this->assertEquals($admin->id_admin, $log->id_admin);
        $this->assertStringContainsString('order_status returned→cancelled', $log->description);
        $this->assertStringContainsString('Erro de faturação reportado pelo cliente', $log->description);
    }
}
