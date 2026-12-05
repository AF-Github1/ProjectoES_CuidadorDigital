<?php

namespace Tests\Feature\Admin\Inventory;

use App\Models\Admin;
use App\Models\AdminActionHistory;
use App\Models\Category;
use App\Models\Equipment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class CategoryCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_read_only_views_and_cannot_mutate(): void
    {
        $readOnly = Admin::factory()->readOnly()->create();
        $cat = Category::factory()->create();

        $this->actingAs($readOnly, 'admin')->get(route('admin.categories.index'))->assertStatus(200);
        $this->actingAs($readOnly, 'admin')->get(route('admin.categories.show', $cat))->assertStatus(200);
        $this->actingAs($readOnly, 'admin')->post(route('admin.categories.store'), [])->assertStatus(403);
        $this->actingAs($readOnly, 'admin')->put(route('admin.categories.update', $cat), [])->assertStatus(403);
        $this->actingAs($readOnly, 'admin')->delete(route('admin.categories.destroy', $cat))->assertStatus(403);
    }

    public function test_partial_crud_clears_nav_cache_and_blocks_delete_with_equipment(): void
    {
        $partial = Admin::factory()->partial()->create();
        Cache::put('nav.categories', collect(['stale']), 60);

        $this->actingAs($partial, 'admin')
            ->post(route('admin.categories.store'), ['name' => 'Compressores', 'description' => 'Ar comprimido'])
            ->assertRedirect(route('admin.categories.index'));

        $this->assertFalse(Cache::has('nav.categories'));
        $cat = Category::where('name', 'Compressores')->firstOrFail();

        // Validation error
        $this->actingAs($partial, 'admin')
            ->from(route('admin.categories.edit', $cat))
            ->put(route('admin.categories.update', $cat), ['name' => ''])
            ->assertSessionHasErrors('name');

        // Update
        $this->actingAs($partial, 'admin')
            ->put(route('admin.categories.update', $cat), ['name' => 'Compressores Industriais'])
            ->assertRedirect(route('admin.categories.index'));
        $this->assertDatabaseHas('category', ['id_category' => $cat->id_category, 'name' => 'Compressores Industriais']);

        // Guarded delete
        $unit = Equipment::factory()->create(['id_category' => $cat->id_category]);
        $this->actingAs($partial, 'admin')
            ->delete(route('admin.categories.destroy', $cat))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('category', ['id_category' => $cat->id_category]);

        // Soft-deleted equipment still blocks deletion (restrictOnDelete FK)
        $unit->delete();
        $this->actingAs($partial, 'admin')
            ->delete(route('admin.categories.destroy', $cat))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('category', ['id_category' => $cat->id_category]);

        // Delete when empty (after permanent purge)
        $unit->forceDelete();
        $this->actingAs($partial, 'admin')
            ->delete(route('admin.categories.destroy', $cat))
            ->assertRedirect(route('admin.categories.index'));

        $this->assertDatabaseMissing('category', ['id_category' => $cat->id_category]);
        $this->assertSame(3, AdminActionHistory::where('id_admin', $partial->id_admin)->count());
    }
}
