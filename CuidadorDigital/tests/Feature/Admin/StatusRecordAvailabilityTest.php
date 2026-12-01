<?php

namespace Tests\Feature\Admin;

use App\Models\Admin;
use App\Models\Equipment;
use App\Models\Specification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StatusRecordAvailabilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_open_maintenance_record_hides_unit_from_catalog_date_availability(): void
    {
        $partial = Admin::factory()->partial()->create();
        $spec = Specification::factory()->create([
            'name' => 'Escavadora Manutenção',
            'brand' => 'UniqueBrandXYZ',
        ]);
        $unit = Equipment::factory()->create(['cat_code' => $spec->cat_code]);

        $from = now()->addDays(2)->toDateString();
        $until = now()->addDays(5)->toDateString();

        // Initially visible in catalog for those dates
        $this->get(route('catalog.index', ['from' => $from, 'until' => $until]))
            ->assertStatus(200)
            ->assertSee('Escavadora Manutenção UniqueBrandXYZ');

        // Partial admin registers an open maintenance record starting today
        $this->actingAs($partial, 'admin')
            ->post(route('admin.status-records.store'), [
                'pin' => $unit->pin,
                'status' => 'manutenção',
                'start_date' => now()->toDateTimeString(),
                'end_date' => null,
                'reason' => 'Revisão geral',
            ])
            ->assertRedirect(route('admin.status-records.index'));

        // Unit disappears from catalogue availability for those dates
        $this->get(route('catalog.index', ['from' => $from, 'until' => $until]))
            ->assertStatus(200)
            ->assertDontSee('Escavadora Manutenção UniqueBrandXYZ');
    }
}
