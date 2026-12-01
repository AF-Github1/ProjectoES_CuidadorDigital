<?php

namespace Tests\Feature\Admin;

use App\Enums\AdminPermission;
use App\Models\Admin;
use App\Models\AdminActionHistory;
use App\Models\Client;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminUserTest extends TestCase
{
    use RefreshDatabase;

    public function test_full_admin_creates_new_admin_who_can_log_in_and_logs_permission_change(): void
    {
        $full = Admin::factory()->full()->create();

        $this->actingAs($full, 'admin')
            ->post(route('admin.admins.store'), [
                'name' => 'Novo Gestor',
                'email' => 'novo.gestor@demo.pt',
                'permission' => 'partial',
                'password' => 'secret1234',
                'password_confirmation' => 'secret1234',
            ])
            ->assertRedirect(route('admin.admins.index'));

        $created = Admin::where('email', 'novo.gestor@demo.pt')->firstOrFail();
        $this->assertSame(AdminPermission::Partial, $created->permission);

        // Permission change is logged
        $this->actingAs($full, 'admin')
            ->put(route('admin.admins.update', $created), [
                'name' => 'Novo Gestor Promovido',
                'email' => 'novo.gestor@demo.pt',
                'permission' => 'full',
            ])
            ->assertRedirect(route('admin.admins.index'));

        $created->refresh();
        $this->assertSame(AdminPermission::Full, $created->permission);

        $log = AdminActionHistory::where('id_admin', $full->id_admin)->latest('id_action')->first();
        $this->assertNotNull($log);
        $this->assertStringContainsString('partial→full', $log->description);

        // Log out full admin and verify created admin can log in via auth flow
        $this->actingAs($full, 'admin')->post(route('logout'));

        $this->post(route('login.store'), [
            'email' => 'novo.gestor@demo.pt',
            'password' => 'secret1234',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($created, 'admin');
    }

    public function test_email_collision_with_client_fails_and_partial_gets_403(): void
    {
        $full = Admin::factory()->full()->create();
        $partial = Admin::factory()->partial()->create();
        $client = Client::factory()->create(['email' => 'existente@cliente.pt']);

        // Partial gets 403
        $this->actingAs($partial, 'admin')->get(route('admin.admins.index'))->assertStatus(403);
        $this->actingAs($partial, 'admin')->post(route('admin.admins.store'), [])->assertStatus(403);

        // Email collision with client fails
        $this->actingAs($full, 'admin')
            ->from(route('admin.admins.create'))
            ->post(route('admin.admins.store'), [
                'name' => 'Colisão',
                'email' => $client->email,
                'permission' => 'read_only',
                'password' => 'secret1234',
                'password_confirmation' => 'secret1234',
            ])
            ->assertSessionHasErrors('email');
    }

    public function test_full_admin_cannot_delete_or_demote_themselves(): void
    {
        $full = Admin::factory()->full()->create();

        // Cannot delete self
        $this->actingAs($full, 'admin')
            ->delete(route('admin.admins.destroy', $full))
            ->assertRedirect(route('admin.admins.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('admin', ['id_admin' => $full->id_admin]);

        // Cannot demote self
        $this->actingAs($full, 'admin')
            ->put(route('admin.admins.update', $full), [
                'name' => $full->name,
                'email' => $full->email,
                'permission' => 'read_only',
            ])
            ->assertRedirect(route('admin.admins.edit', $full))
            ->assertSessionHas('error');

        $this->assertSame(AdminPermission::Full, $full->fresh()->permission);
    }
}
