<?php

namespace Tests\Feature\Auth;

use App\Enums\NucleusPermission;
use App\Enums\UserRole;
use App\Models\Nucleus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        RateLimiter::clear('register:127.0.0.1');
    }

    public function test_patient_registration_auto_creates_nucleus_config_and_super_admin_membership(): void
    {
        $this->get('/registo')->assertOk();

        $response = $this->post('/registo', [
            'role' => 'patient',
            'name' => 'Teresa Vieira',
            'email' => 'Nova.Utente@cuidadordigital.store',
            'phone' => '+351 961 000 111',
            'password' => 'segredo123',
            'password_confirmation' => 'segredo123',
            'birth_date' => '1952-04-14',
            'conditions' => 'Hipertensão',
        ]);

        $response->assertRedirect(route('home'));

        $user = User::where('email', 'nova.utente@cuidadordigital.store')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertSame(UserRole::Patient, $user->role);

        $nucleus = Nucleus::where('patient_id', $user->id)->firstOrFail();
        $this->assertSame('Núcleo de Teresa', $nucleus->name);
        $this->assertSame($user->id, $nucleus->super_admin_id);
        $this->assertTrue($user->isSuperAdminOf($nucleus));
        $this->assertSame(NucleusPermission::Full, $user->permissionIn($nucleus));
        $this->assertNotNull($nucleus->config);
        $this->assertSame(10, $nucleus->config->notification_interval_minutes);
    }

    public function test_caregiver_registration_creates_account_without_nucleus(): void
    {
        $response = $this->post('/registo', [
            'role' => 'caregiver',
            'name' => 'Maria Costa',
            'email' => 'nova.cuidadora@cuidadordigital.store',
            'phone' => '+351 912 000 222',
            'password' => 'segredo123',
            'password_confirmation' => 'segredo123',
        ]);

        $response->assertRedirect(route('home'));

        $user = User::where('email', 'nova.cuidadora@cuidadordigital.store')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertSame(UserRole::Caregiver, $user->role);
        $this->assertSame(0, Nucleus::count());
        $this->assertCount(0, $user->nuclei);
    }

    public function test_registration_rejects_duplicate_email_or_phone_and_mismatched_password(): void
    {
        User::factory()->create([
            'email' => 'existing@cuidadordigital.store',
            'phone' => '+351 911 111 111',
        ]);

        $response = $this->from('/registo')->post('/registo', [
            'role' => 'caregiver',
            'name' => 'Outro Nome',
            'email' => 'existing@cuidadordigital.store',
            'phone' => '+351 911 111 111',
            'password' => 'segredo123',
            'password_confirmation' => 'diferente123',
        ]);

        $response->assertRedirect('/registo')
            ->assertSessionHasErrors([
                'email' => 'Este email já tem conta. Inicie sessão.',
                'phone',
                'password' => 'As palavras-passe não coincidem.',
            ]);
    }

    public function test_registration_is_rate_limited(): void
    {
        for ($i = 0; $i < 10; $i++) {
            RateLimiter::hit('register:127.0.0.1', 60);
        }

        $response = $this->from('/registo')->post('/registo', [
            'role' => 'caregiver',
            'name' => 'Bloqueado Teste',
            'email' => 'bloqueado@cuidadordigital.store',
            'phone' => '+351 919 999 888',
            'password' => 'segredo123',
            'password_confirmation' => 'segredo123',
        ]);

        $response->assertRedirect('/registo')
            ->assertSessionHasErrors('email');
        $this->assertStringContainsString('Demasiadas tentativas', session('errors')->first('email'));
        $this->assertDatabaseMissing('users', ['email' => 'bloqueado@cuidadordigital.store']);
    }
}
