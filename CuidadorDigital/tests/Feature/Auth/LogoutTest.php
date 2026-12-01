<?php

namespace Tests\Feature\Auth;

use App\Models\Admin;
use App\Models\Client;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LogoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_client_can_log_out_and_becomes_guest_on_both_guards(): void
    {
        $client = Client::factory()->create();

        $response = $this->actingAs($client, 'client')
            ->post(route('logout'));

        $response->assertRedirect('/');
        $this->assertGuest('client');
        $this->assertGuest('admin');
    }

    public function test_admin_can_log_out_and_becomes_guest_on_both_guards(): void
    {
        $admin = Admin::factory()->full()->create();

        $response = $this->actingAs($admin, 'admin')
            ->post(route('logout'));

        $response->assertRedirect('/');
        $this->assertGuest('client');
        $this->assertGuest('admin');
    }

    public function test_logout_requires_post_and_rejects_get_with_405(): void
    {
        $client = Client::factory()->create();

        $response = $this->actingAs($client, 'client')
            ->get('/logout');

        $response->assertStatus(405);
    }
}
