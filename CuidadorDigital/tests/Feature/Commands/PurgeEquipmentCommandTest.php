<?php

namespace Tests\Feature\Commands;

use App\Commands\CommandInvoker;
use App\Commands\PurgeEquipmentCommand;
use App\Enums\RentalStatus;
use App\Exceptions\InvalidRentalTransition;
use App\Models\Admin;
use App\Models\AdminActionHistory;
use App\Models\Equipment;
use App\Models\RentalRecord;
use App\Models\StatusRecord;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PurgeEquipmentCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_purge_command_removes_discarded_equipment_and_all_historical_associations_atomically(): void
    {
        $fullAdmin = Admin::factory()->full()->create();
        $unit = Equipment::factory()->create();
        $pin = $unit->pin;

        $pastRental = RentalRecord::factory()->create([
            'order_status' => RentalStatus::Returned,
        ]);
        $pastRental->equipment()->attach($pin);

        $statusRecord = StatusRecord::factory()->create([
            'pin' => $pin,
        ]);

        // First discard (soft delete) — history must remain intact
        $unit->delete();
        $this->assertSoftDeleted('equipment', ['pin' => $pin]);
        $this->assertDatabaseHas('equipment_order', ['pin' => $pin, 'id_record' => $pastRental->id_record]);
        $this->assertDatabaseHas('status_record', ['id_status_record' => $statusRecord->id_status_record]);

        // Now explicitly purge via CommandInvoker
        $invoker = app(CommandInvoker::class);
        $purgedPin = $invoker->run(new PurgeEquipmentCommand($unit), $fullAdmin);

        $this->assertSame($pin, $purgedPin);
        $this->assertDatabaseMissing('equipment', ['pin' => $pin]);
        $this->assertDatabaseMissing('equipment_order', ['pin' => $pin]);
        $this->assertDatabaseMissing('status_record', ['pin' => $pin]);
        $this->assertDatabaseHas('rental_record', ['id_record' => $pastRental->id_record]);

        $this->assertSame(1, AdminActionHistory::where('id_admin', $fullAdmin->id_admin)->count());
        $log = AdminActionHistory::where('id_admin', $fullAdmin->id_admin)->firstOrFail();
        $this->assertStringContainsString("PIN {$pin}", $log->description);
    }

    public function test_purge_command_refuses_equipment_with_non_terminal_rental_and_preserves_records(): void
    {
        $fullAdmin = Admin::factory()->full()->create();
        $unit = Equipment::factory()->create();
        $pin = $unit->pin;

        $activeRental = RentalRecord::factory()->create([
            'order_status' => RentalStatus::Active,
        ]);
        $activeRental->equipment()->attach($pin);

        $statusRecord = StatusRecord::factory()->create(['pin' => $pin]);

        $invoker = app(CommandInvoker::class);

        try {
            $invoker->run(new PurgeEquipmentCommand($unit), $fullAdmin);
            $this->fail('Expected InvalidRentalTransition to be thrown.');
        } catch (InvalidRentalTransition) {
            // Expected
        }

        $this->assertDatabaseHas('equipment', ['pin' => $pin, 'deleted_at' => null]);
        $this->assertDatabaseHas('equipment_order', ['pin' => $pin, 'id_record' => $activeRental->id_record]);
        $this->assertDatabaseHas('status_record', ['id_status_record' => $statusRecord->id_status_record]);
        $this->assertSame(0, AdminActionHistory::where('id_admin', $fullAdmin->id_admin)->count());
    }
}
