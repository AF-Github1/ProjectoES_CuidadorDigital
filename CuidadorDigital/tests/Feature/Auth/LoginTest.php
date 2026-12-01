<?php

namespace Tests\Feature\Auth;

use App\Models\Admin;
use App\Models\AdminActionHistory;
use App\Models\Client;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        RateLimiter::clear('throttle@example.pt|127.0.0.1');
    }

    public function test_login_page_renders(): void
    {
        $response = $this->get(route('login'));

        $response->assertStatus(200);
        $response->assertSee('Iniciar sessão');
    }

    public function test_client_can_log_in(): void
    {
        $client = Client::factory()->create([
            'email' => 'cliente@example.pt',
            'password' => 'password',
        ]);

        $response = $this->post(route('login.store'), [
            'email' => 'cliente@example.pt',
            'password' => 'password',
        ]);

        $response->assertRedirect(route('client.dashboard'));
        $this->assertAuthenticatedAs($client, 'client');
        $this->assertGuest('admin');
    }

    public function test_admin_can_log_in_is_logged_in_audit_and_always_sent_to_dashboard(): void
    {
        $admin = Admin::factory()->full()->create([
            'email' => 'admin@example.pt',
            'password' => 'password',
        ]);

        // Even if the admin tried to visit another admin page before logging in,
        // login must redirect directly to the dashboard.
        $this->get(route('admin.clients.index'))->assertRedirect(route('login'));

        $response = $this->post(route('login.store'), [
            'email' => 'admin@example.pt',
            'password' => 'password',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin, 'admin');
        $this->assertGuest('client');

        $this->assertTrue(
            AdminActionHistory::where('id_admin', $admin->id_admin)
                ->where('description', 'like', '%Iniciou sessão%')
                ->exists()
        );
    }

    public function test_wrong_password_fails_and_stays_guest(): void
    {
        Client::factory()->create([
            'email' => 'cliente@example.pt',
            'password' => 'password',
        ]);

        $response = $this->from(route('login'))->post(route('login.store'), [
            'email' => 'cliente@example.pt',
            'password' => 'errada',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('email');
        $this->assertGuest('client');
        $this->assertGuest('admin');
    }

    public function test_remember_me_sets_remember_token(): void
    {
        $client = Client::factory()->create([
            'email' => 'lembrar@example.pt',
            'password' => 'password',
        ]);

        $this->assertNull($client->remember_token);

        $response = $this->post(route('login.store'), [
            'email' => 'lembrar@example.pt',
            'password' => 'password',
            'remember' => '1',
        ]);

        $response->assertRedirect(route('client.dashboard'));
        $client->refresh();
        $this->assertNotNull($client->remember_token);
    }

    public function test_sixth_rapid_failed_attempt_is_throttled(): void
    {
        Client::factory()->create([
            'email' => 'throttle@example.pt',
            'password' => 'password',
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->from(route('login'))->post(route('login.store'), [
                'email' => 'throttle@example.pt',
                'password' => 'errada',
            ])->assertSessionHasErrors('email');
        }

        $response = $this->from(route('login'))->post(route('login.store'), [
            'email' => 'throttle@example.pt',
            'password' => 'password',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('email');
        $this->assertStringContainsString('Demasiadas tentativas', session('errors')->first('email'));
        $this->assertGuest('client');
    }

    public function test_cross_role_intended_url_is_discarded_on_login(): void
    {
        $client = Client::factory()->create([
            'email' => 'cliente.intended@example.pt',
            'password' => 'password',
        ]);

        // Guest hits /admin first, gets redirected to login with url.intended = /admin
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));

        $response = $this->post(route('login.store'), [
            'email' => 'cliente.intended@example.pt',
            'password' => 'password',
        ]);

        $response->assertRedirect(route('client.dashboard'));
        $this->assertAuthenticatedAs($client, 'client');
    }
}
