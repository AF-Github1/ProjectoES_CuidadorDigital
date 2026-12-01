<?php

namespace Tests\Feature\Commands;

use App\Commands\CommandInvoker;
use App\Commands\ResolveOrderCommand;
use App\Models\Admin;
use App\Models\Order;
use App\Models\Technician;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ResolveOrderCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_resolves_order_syncs_technicians_and_logs_admin_action(): void
    {
        $admin = Admin::factory()->partial()->create();
        $order = Order::factory()->support()->create([
            'status' => 'pending',
            'technician' => null,
        ]);
        $tech1 = Technician::factory()->create();
        $tech2 = Technician::factory()->create();

        $resolved = app(CommandInvoker::class)->run(
            new ResolveOrderCommand($order, 'completed', [$tech1->id_technician, $tech2->id_technician]),
            $admin
        );

        $this->assertSame('completed', $resolved->status);
        $this->assertEquals($tech1->id_technician, $resolved->technician);
        $this->assertEqualsCanonicalizing(
            [$tech1->id_technician, $tech2->id_technician],
            $resolved->technicians->pluck('id_technician')->all()
        );
        $this->assertDatabaseCount('admin_action_history', 1);
    }
}
