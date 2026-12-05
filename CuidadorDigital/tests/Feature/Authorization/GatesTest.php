<?php

namespace Tests\Feature\Authorization;

use App\Models\Admin;
use App\Models\Client;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class GatesTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_denied_every_gate(): void
    {
        $gates = [
            'rent',
            'admin.view',
            'admin.manage-inventory',
            'admin.process-rentals',
            'admin.force-edit-clients',
            'admin.manage-admins',
            'admin.purge-equipment',
        ];

        foreach ($gates as $gate) {
            $this->assertFalse(
                Gate::forUser(null)->allows($gate),
                "Guest should not be allowed gate [{$gate}]."
            );
        }
    }

    public function test_client_can_only_rent(): void
    {
        $client = Client::factory()->create();

        $this->assertTrue(Gate::forUser($client)->allows('rent'));
        $this->assertFalse(Gate::forUser($client)->allows('admin.view'));
        $this->assertFalse(Gate::forUser($client)->allows('admin.manage-inventory'));
        $this->assertFalse(Gate::forUser($client)->allows('admin.process-rentals'));
        $this->assertFalse(Gate::forUser($client)->allows('admin.force-edit-clients'));
        $this->assertFalse(Gate::forUser($client)->allows('admin.manage-admins'));
        $this->assertFalse(Gate::forUser($client)->allows('admin.purge-equipment'));
    }

    public function test_read_only_admin_permissions(): void
    {
        $admin = Admin::factory()->readOnly()->create();

        $this->assertFalse(Gate::forUser($admin)->allows('rent'));
        $this->assertTrue(Gate::forUser($admin)->allows('admin.view'));
        $this->assertFalse(Gate::forUser($admin)->allows('admin.manage-inventory'));
        $this->assertFalse(Gate::forUser($admin)->allows('admin.process-rentals'));
        $this->assertFalse(Gate::forUser($admin)->allows('admin.force-edit-clients'));
        $this->assertFalse(Gate::forUser($admin)->allows('admin.manage-admins'));
        $this->assertFalse(Gate::forUser($admin)->allows('admin.purge-equipment'));
    }

    public function test_partial_admin_permissions(): void
    {
        $admin = Admin::factory()->partial()->create();

        $this->assertFalse(Gate::forUser($admin)->allows('rent'));
        $this->assertTrue(Gate::forUser($admin)->allows('admin.view'));
        $this->assertTrue(Gate::forUser($admin)->allows('admin.manage-inventory'));
        $this->assertTrue(Gate::forUser($admin)->allows('admin.process-rentals'));
        $this->assertFalse(Gate::forUser($admin)->allows('admin.force-edit-clients'));
        $this->assertFalse(Gate::forUser($admin)->allows('admin.manage-admins'));
        $this->assertFalse(Gate::forUser($admin)->allows('admin.purge-equipment'));
    }

    public function test_full_admin_permissions(): void
    {
        $admin = Admin::factory()->full()->create();

        $this->assertFalse(Gate::forUser($admin)->allows('rent'));
        $this->assertTrue(Gate::forUser($admin)->allows('admin.view'));
        $this->assertTrue(Gate::forUser($admin)->allows('admin.manage-inventory'));
        $this->assertTrue(Gate::forUser($admin)->allows('admin.process-rentals'));
        $this->assertTrue(Gate::forUser($admin)->allows('admin.force-edit-clients'));
        $this->assertTrue(Gate::forUser($admin)->allows('admin.manage-admins'));
        $this->assertTrue(Gate::forUser($admin)->allows('admin.purge-equipment'));
    }
}
