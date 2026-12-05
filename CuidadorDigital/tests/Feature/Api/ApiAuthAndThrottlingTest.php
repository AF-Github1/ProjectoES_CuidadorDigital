<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class ApiAuthAndThrottlingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        RateLimiter::clear('api-register:127.0.0.1');
        RateLimiter::clear('api-login:admin@cuidadordigital.store|127.0.0.1');
    }

    public function test_api_register_patient_and_caregiver_returns_201_with_bearer_token(): void
    {
        $patientRes = $this->postJson('/api/v1/auth/register', [
            'role' => 'patient',
            'name' => 'Teresa Vieira',
            'email' => 'nova.api@cuidadordigital.store',
            'phone' => '+351 961 999 001',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $patientRes->assertCreated()
            ->assertJsonPath('token_type', 'Bearer')
            ->assertJsonPath('user.role', 'patient')
            ->assertJsonCount(1, 'nuclei');

        $caregiverRes = $this->postJson('/api/process/auth/register', [
            'role' => 'caregiver',
            'name' => 'Maria Costa',
            'email' => 'cuidadora.api@cuidadordigital.store',
            'phone' => '+351 912 999 002',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $caregiverRes->assertCreated()
            ->assertJsonPath('user.role', 'caregiver')
            ->assertJsonCount(0, 'nuclei');
    }

    public function test_api_login_returns_401_on_bad_credentials_429_on_throttle_and_logout_revokes_token(): void
    {
        User::factory()->patient()->create([
            'email' => 'admin@cuidadordigital.store',
            'password' => 'password',
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/auth/login', [
                'email' => 'admin@cuidadordigital.store',
                'password' => 'wrong-pass',
            ])->assertUnauthorized();
        }

        // 6th attempt returns 429 Too Many Requests
        $this->postJson('/api/v1/auth/login', [
            'email' => 'admin@cuidadordigital.store',
            'password' => 'password',
        ])->assertStatus(429);

        RateLimiter::clear('api-login:admin@cuidadordigital.store|127.0.0.1');

        $loginRes = $this->postJson('/api/v1/auth/login', [
            'email' => 'admin@cuidadordigital.store',
            'password' => 'password',
        ])->assertOk();

        $token = $loginRes->json('token');
        $this->assertNotEmpty($token);

        $this->withToken($token)
            ->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('user.email', 'admin@cuidadordigital.store');

        $this->withToken($token)
            ->postJson('/api/v1/auth/logout')
            ->assertOk();

        app('auth')->forgetGuards();

        $this->withToken($token)
            ->getJson('/api/v1/auth/me')
            ->assertUnauthorized();
    }
}
