<?php

namespace Tests\Feature\Client;

use App\Models\Admin;
use App\Models\Client;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_client_can_update_profile_details(): void
    {
        $client = Client::factory()->create([
            'name' => 'Antigo Nome',
            'email' => 'antigo@demo.pt',
            'phone' => '912000001',
            'address' => 'Rua Velha 1',
        ]);

        $this->actingAs($client, 'client')
            ->get(route('client.profile.edit'))
            ->assertStatus(200)
            ->assertSee('Antigo Nome');

        $this->actingAs($client, 'client')
            ->put(route('client.profile.update'), [
                'name' => 'Novo Nome',
                'email' => 'novo@demo.pt',
                'phone' => '919888777',
                'address' => 'Avenida Nova 42',
            ])
            ->assertRedirect(route('client.profile.edit'))
            ->assertSessionHas('success');

        $client->refresh();
        $this->assertSame('Novo Nome', $client->name);
        $this->assertSame('novo@demo.pt', $client->email);
        $this->assertSame('919888777', $client->phone);
        $this->assertSame('Avenida Nova 42', $client->address);
    }

    public function test_password_change_requires_valid_current_password(): void
    {
        $client = Client::factory()->create([
            'password' => 'old-secret-123',
        ]);

        // Wrong current password fails
        $this->actingAs($client, 'client')
            ->from(route('client.profile.edit'))
            ->put(route('client.profile.update'), [
                'name' => $client->name,
                'email' => $client->email,
                'phone' => $client->phone,
                'current_password' => 'wrong-password',
                'password' => 'new-secret-456',
                'password_confirmation' => 'new-secret-456',
            ])
            ->assertRedirect(route('client.profile.edit'))
            ->assertSessionHasErrors('current_password');

        $client->refresh();
        $this->assertTrue(Hash::check('old-secret-123', $client->password));

        // Correct current password updates password
        $this->actingAs($client, 'client')
            ->put(route('client.profile.update'), [
                'name' => $client->name,
                'email' => $client->email,
                'phone' => $client->phone,
                'current_password' => 'old-secret-123',
                'password' => 'new-secret-456',
                'password_confirmation' => 'new-secret-456',
            ])
            ->assertRedirect(route('client.profile.edit'))
            ->assertSessionHas('success');

        $client->refresh();
        $this->assertTrue(Hash::check('new-secret-456', $client->password));
    }

    public function test_email_must_be_unique_across_clients_and_admins(): void
    {
        $client = Client::factory()->create(['email' => 'meu@demo.pt']);
        $otherClient = Client::factory()->create(['email' => 'outro@demo.pt']);
        $admin = Admin::factory()->create(['email' => 'chefe@demo.pt']);

        // Duplicate client email fails
        $this->actingAs($client, 'client')
            ->from(route('client.profile.edit'))
            ->put(route('client.profile.update'), [
                'name' => $client->name,
                'email' => $otherClient->email,
                'phone' => $client->phone,
            ])
            ->assertRedirect(route('client.profile.edit'))
            ->assertSessionHasErrors('email');

        // Duplicate admin email fails
        $this->actingAs($client, 'client')
            ->from(route('client.profile.edit'))
            ->put(route('client.profile.update'), [
                'name' => $client->name,
                'email' => $admin->email,
                'phone' => $client->phone,
            ])
            ->assertRedirect(route('client.profile.edit'))
            ->assertSessionHasErrors('email');
    }
}
