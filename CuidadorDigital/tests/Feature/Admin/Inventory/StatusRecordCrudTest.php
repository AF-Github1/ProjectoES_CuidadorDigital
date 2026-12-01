<?php

namespace Tests\Feature\Admin\Inventory;

use App\Enums\RentalStatus;
use App\Models\Admin;
use App\Models\AdminActionHistory;
use App\Models\Equipment;
use App\Models\RentalRecord;
use App\Models\StatusRecord;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StatusRecordCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_read_only_views_and_cannot_mutate(): void
    {
        $readOnly = Admin::factory()->readOnly()->create();
        $record = StatusRecord::factory()->create();

        $this->actingAs($readOnly, 'admin')->get(route('admin.status-records.index'))->assertStatus(200);
        $this->actingAs($readOnly, 'admin')->get(route('admin.status-records.show', $record))->assertStatus(200);
        $this->actingAs($readOnly, 'admin')->post(route('admin.status-records.store'), [])->assertStatus(403);
        $this->actingAs($readOnly, 'admin')->put(route('admin.status-records.update', $record), [])->assertStatus(403);
        $this->actingAs($readOnly, 'admin')->delete(route('admin.status-records.destroy', $record))->assertStatus(403);
    }

    public function test_partial_crud_warns_on_overlap_and_validates_end_date(): void
    {
        $partial = Admin::factory()->partial()->create();
        $unit = Equipment::factory()->create();

        $rental = RentalRecord::factory()->create([
            'order_status' => RentalStatus::Reserved,
            'rental_date' => now()->addDays(2)->toDateString(),
            'max_return_date' => now()->addDays(6)->toDateString(),
        ]);
        $rental->equipment()->attach($unit->pin);

        // Validation failure: end_date < start_date
        $this->actingAs($partial, 'admin')
            ->from(route('admin.status-records.create'))
            ->post(route('admin.status-records.store'), [
                'pin' => $unit->pin,
                'status' => 'manutenção',
                'start_date' => now()->addDays(5)->toDateString(),
                'end_date' => now()->addDays(2)->toDateString(),
            ])
            ->assertSessionHasErrors('end_date');

        // Store overlapping reserved rental -> succeeds AND flashes warning naming the rental
        $this->actingAs($partial, 'admin')
            ->post(route('admin.status-records.store'), [
                'pin' => $unit->pin,
                'status' => 'avaria',
                'start_date' => now()->addDays(3)->toDateString(),
                'end_date' => now()->addDays(5)->toDateString(),
                'reason' => 'Substituição de mangueira',
            ])
            ->assertRedirect(route('admin.status-records.index'))
            ->assertSessionHas('success')
            ->assertSessionHas('warning');

        $record = StatusRecord::where('pin', $unit->pin)->firstOrFail();

        // Update
        $this->actingAs($partial, 'admin')
            ->put(route('admin.status-records.update', $record), [
                'pin' => $unit->pin,
                'status' => 'inspeção',
                'start_date' => now()->addDays(10)->toDateString(),
                'end_date' => now()->addDays(11)->toDateString(),
                'reason' => 'Inspeção anual',
            ])
            ->assertRedirect(route('admin.status-records.index'));

        $this->assertDatabaseHas('status_record', [
            'id_status_record' => $record->id_status_record,
            'status' => 'inspeção',
        ]);

        // Destroy
        $this->actingAs($partial, 'admin')
            ->delete(route('admin.status-records.destroy', $record))
            ->assertRedirect(route('admin.status-records.index'));

        $this->assertDatabaseMissing('status_record', ['id_status_record' => $record->id_status_record]);
        $this->assertSame(3, AdminActionHistory::where('id_admin', $partial->id_admin)->count());
    }
}
