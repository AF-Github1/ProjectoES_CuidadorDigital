<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_request_password_reset_link_and_reset_password(): void
    {
        Notification::fake();
        RateLimiter::clear('password-reset:admin@cuidadordigital.store|127.0.0.1');

        $user = User::factory()->patient()->create([
            'email' => 'admin@cuidadordigital.store',
            'password' => 'antiga123',
        ]);

        $this->get('/recuperar-palavra-passe')->assertOk();

        $this->post('/recuperar-palavra-passe', [
            'email' => 'admin@cuidadordigital.store',
        ])->assertSessionHas('status');

        $capturedToken = null;
        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use (&$capturedToken): bool {
            $capturedToken = $notification->token;

            return true;
        });

        $this->assertNotNull($capturedToken);

        $this->get("/redefinir-palavra-passe/{$capturedToken}?email={$user->email}")
            ->assertOk();

        $resetResponse = $this->post('/redefinir-palavra-passe', [
            'token' => $capturedToken,
            'email' => $user->email,
            'password' => 'novapalavra123',
            'password_confirmation' => 'novapalavra123',
        ]);

        $resetResponse->assertRedirect(route('login'))
            ->assertSessionHas('status');

        $this->assertTrue(Hash::check('novapalavra123', $user->fresh()->password));
    }
}
