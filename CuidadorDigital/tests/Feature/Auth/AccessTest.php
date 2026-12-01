<?php

namespace Tests\Feature\Auth;

use App\Models\Admin;
use App\Models\Client;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_from_client_and_admin_dashboards(): void
    {
        $this->get(route('client.dashboard'))->assertRedirect(route('login'));
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
    }

    public function test_client_is_blocked_from_admin_dashboard_with_403(): void
    {
        $client = Client::factory()->create();

        $this->actingAs($client, 'client')
            ->get(route('admin.dashboard'))
            ->assertStatus(403)
            ->assertSee('Acesso restrito a administradores.');
    }

    public function test_admin_is_blocked_from_client_dashboard_with_403(): void
    {
        $admin = Admin::factory()->full()->create();

        $this->actingAs($admin, 'admin')
            ->get(route('client.dashboard'))
            ->assertStatus(403)
            ->assertSee('Contas de administração não podem efetuar alugueres.');
    }

    public function test_authenticated_client_is_redirected_away_from_login_and_register(): void
    {
        $client = Client::factory()->create();

        $this->actingAs($client, 'client')
            ->get(route('login'))
            ->assertRedirect(route('client.dashboard'));

        $this->actingAs($client, 'client')
            ->get(route('register'))
            ->assertRedirect(route('client.dashboard'));
    }

    public function test_authenticated_admin_is_redirected_away_from_login_and_register(): void
    {
        $admin = Admin::factory()->full()->create();

        $this->actingAs($admin, 'admin')
            ->get(route('login'))
            ->assertRedirect(route('admin.dashboard'));

        $this->actingAs($admin, 'admin')
            ->get(route('register'))
            ->assertRedirect(route('admin.dashboard'));
    }
}
