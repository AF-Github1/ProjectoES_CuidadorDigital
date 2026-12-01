<?php

namespace Tests\Feature\Admin;

use App\Models\Admin;
use App\Models\AdminActionHistory;
use App\Models\Client;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ActionHistoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_lists_entries_newest_first_and_filters_by_admin_and_text(): void
    {
        $adminA = Admin::factory()->full()->create(['name' => 'Admin Alfa']);
        $adminB = Admin::factory()->partial()->create(['name' => 'Admin Beta']);
        $readOnly = Admin::factory()->readOnly()->create();

        AdminActionHistory::create([
            'id_admin' => $adminA->id_admin,
            'description' => 'Ação mais antiga de Alfa',
            'action_date' => now()->subDays(2),
        ]);
        AdminActionHistory::create([
            'id_admin' => $adminB->id_admin,
            'description' => 'Ação mais recente de Beta sobre PIN 999',
            'action_date' => now(),
        ]);

        // Newest first
        $response = $this->actingAs($readOnly, 'admin')->get(route('admin.actions.index'));
        $response->assertStatus(200);
        $response->assertSeeInOrder([
            'Ação mais recente de Beta sobre PIN 999',
            'Ação mais antiga de Alfa',
        ]);

        // Filter by admin
        $byAdmin = $this->actingAs($readOnly, 'admin')
            ->get(route('admin.actions.index', ['admin' => $adminA->id_admin]));
        $byAdmin->assertSee('Ação mais antiga de Alfa');
        $byAdmin->assertDontSee('Ação mais recente de Beta sobre PIN 999');

        // Filter by text
        $byText = $this->actingAs($readOnly, 'admin')
            ->get(route('admin.actions.index', ['q' => 'PIN 999']));
        $byText->assertSee('Ação mais recente de Beta sobre PIN 999');
        $byText->assertDontSee('Ação mais antiga de Alfa');
    }

    public function test_client_gets_403_and_guest_redirects_to_login(): void
    {
        $this->get(route('admin.actions.index'))->assertRedirect(route('login'));

        $client = Client::factory()->create();
        $this->actingAs($client, 'client')
            ->get(route('admin.actions.index'))
            ->assertStatus(403);
    }
}
