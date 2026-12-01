<?php

namespace Tests\Feature\Auth;

use App\Models\Admin;
use App\Models\Client;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_page_renders(): void
    {
        $response = $this->get(route('register'));

        $response->assertStatus(200);
        $response->assertSee('Criar conta de cliente');
    }

    public function test_valid_registration_creates_client_with_hashed_password_and_authenticates(): void
    {
        $response = $this->post(route('register.store'), [
            'name' => 'Maria Silva',
            'email' => 'maria.silva@example.pt',
            'phone' => '961112233',
            'address' => 'Rua Direita, 10, Ponta Delgada',
            'password' => 'segredo123',
            'password_confirmation' => 'segredo123',
        ]);

        $response->assertRedirect(route('client.dashboard'));

        $client = Client::where('email', 'maria.silva@example.pt')->first();
        $this->assertNotNull($client);
        $this->assertNotSame('segredo123', $client->password);
        $this->assertTrue(Hash::check('segredo123', $client->password));
        $this->assertAuthenticatedAs($client, 'client');
        $this->assertGuest('admin');
    }

    public function test_registration_fails_with_duplicate_client_email(): void
    {
        Client::factory()->create(['email' => 'existente@example.pt']);

        $response = $this->from(route('register'))->post(route('register.store'), [
            'name' => 'Outro Cliente',
            'email' => 'existente@example.pt',
            'phone' => '962223344',
            'password' => 'segredo123',
            'password_confirmation' => 'segredo123',
        ]);

        $response->assertRedirect(route('register'));
        $response->assertSessionHasErrors('email');
        $this->assertGuest('client');
    }

    public function test_registration_fails_with_duplicate_admin_email(): void
    {
        Admin::factory()->create(['email' => 'admin@example.pt']);

        $response = $this->from(route('register'))->post(route('register.store'), [
            'name' => 'Cliente Conflito',
            'email' => 'admin@example.pt',
            'phone' => '963334455',
            'password' => 'segredo123',
            'password_confirmation' => 'segredo123',
        ]);

        $response->assertRedirect(route('register'));
        $response->assertSessionHasErrors('email');
        $this->assertGuest('client');
    }

    public function test_registration_fails_when_password_confirmation_mismatches(): void
    {
        $response = $this->from(route('register'))->post(route('register.store'), [
            'name' => 'Carlos Pereira',
            'email' => 'carlos@example.pt',
            'phone' => '964445566',
            'password' => 'segredo123',
            'password_confirmation' => 'diferente999',
        ]);

        $response->assertRedirect(route('register'));
        $response->assertSessionHasErrors('password');
        $this->assertDatabaseMissing('client', ['email' => 'carlos@example.pt']);
        $this->assertGuest('client');
    }
}
