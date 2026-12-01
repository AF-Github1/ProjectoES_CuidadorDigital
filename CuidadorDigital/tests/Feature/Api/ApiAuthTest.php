<?php

namespace Tests\Feature\Api;

use App\Models\Admin;
use App\Models\Client;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_client_and_admin_can_obtain_tokens_fetch_me_and_logout_revokes_token(): void
    {
        $client = Client::factory()->create([
            'email' => 'api.cliente@demo.pt',
            'password' => 'password123',
        ]);

        $login = $this->postJson('/api/v1/auth/login', [
            'email' => 'api.cliente@demo.pt',
            'password' => 'password123',
            'device_name' => 'phpunit',
        ]);

        $login->assertStatus(200)
            ->assertJsonPath('type', 'client')
            ->assertJsonStructure([
                'token',
                'type',
                'user' => ['id_user', 'name', 'email', 'phone', 'address'],
            ])
            ->assertJsonMissing(['password']);

        $token = $login->json('token');

        // /me with token
        $this->withToken($token)
            ->getJson('/api/v1/auth/me')
            ->assertStatus(200)
            ->assertJsonPath('type', 'client')
            ->assertJsonPath('user.id_user', $client->id_user)
            ->assertJsonMissing(['password']);

        // Logout revokes token
        $this->withToken($token)
            ->postJson('/api/v1/auth/logout')
            ->assertStatus(200);

        $this->assertDatabaseCount('personal_access_tokens', 0);

        // Next call with revoked token gets 401
        app('auth')->forgetGuards();
        $this->withToken($token)
            ->getJson('/api/v1/auth/me')
            ->assertStatus(401);

        // Admin login
        $admin = Admin::factory()->full()->create([
            'email' => 'api.admin@demo.pt',
            'password' => 'adminpass123',
        ]);

        $adminLogin = $this->postJson('/api/v1/auth/login', [
            'email' => 'api.admin@demo.pt',
            'password' => 'adminpass123',
        ]);

        $adminLogin->assertStatus(200)
            ->assertJsonPath('type', 'admin')
            ->assertJsonPath('user.id_admin', $admin->id_admin)
            ->assertJsonMissing(['password']);
    }

    public function test_wrong_credentials_return_422_and_unauthenticated_me_returns_401(): void
    {
        Client::factory()->create([
            'email' => 'user@demo.pt',
            'password' => 'correct-pass',
        ]);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'user@demo.pt',
            'password' => 'wrong-pass',
        ])->assertStatus(422)
            ->assertJsonValidationErrors('email');

        $this->getJson('/api/v1/auth/me')->assertStatus(401);
    }
}
