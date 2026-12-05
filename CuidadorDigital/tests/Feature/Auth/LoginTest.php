<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        RateLimiter::clear('login:admin@cuidadordigital.store|127.0.0.1');
    }

    public function test_user_can_login_with_valid_credentials_and_session_regenerates(): void
    {
        $user = User::factory()->patient()->create([
            'email' => 'admin@cuidadordigital.store',
            'password' => 'password',
        ]);

        $this->get('/login')->assertOk();
        $oldSessionId = session()->getId();

        $response = $this->post('/login', [
            'email' => 'ADMIN@cuidadordigital.store',
            'password' => 'password',
        ]);

        $response->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($user);
        $this->assertNotSame($oldSessionId, session()->getId());
    }

    public function test_login_fails_with_wrong_password_and_returns_portuguese_error(): void
    {
        User::factory()->create([
            'email' => 'admin@cuidadordigital.store',
            'password' => 'password',
        ]);

        $response = $this->from('/login')->post('/login', [
            'email' => 'admin@cuidadordigital.store',
            'password' => 'wrong-password',
        ]);

        $response->assertRedirect('/login')
            ->assertSessionHasErrors(['email' => 'Email ou palavra-passe incorretos.']);
        $this->assertGuest();
    }

    public function test_login_is_throttled_after_five_failed_attempts(): void
    {
        User::factory()->create([
            'email' => 'admin@cuidadordigital.store',
            'password' => 'password',
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->from('/login')->post('/login', [
                'email' => 'admin@cuidadordigital.store',
                'password' => 'wrong-password',
            ])->assertSessionHasErrors(['email' => 'Email ou palavra-passe incorretos.']);
        }

        $throttled = $this->from('/login')->post('/login', [
            'email' => 'admin@cuidadordigital.store',
            'password' => 'password',
        ]);

        $throttled->assertRedirect('/login')
            ->assertSessionHasErrors('email');
        $this->assertStringContainsString(
            'Demasiadas tentativas',
            session('errors')->first('email')
        );
        $this->assertGuest();
    }

    public function test_authenticated_user_redirected_away_from_login(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/login')
            ->assertRedirect(route('home'));
    }
}
