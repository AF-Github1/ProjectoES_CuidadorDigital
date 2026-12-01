<?php

namespace Tests\Feature\Authorization;

use App\Models\Admin;
use App\Models\Client;
use App\Models\RentalRecord;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class RentalRecordPolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_client_permissions_on_own_rental(): void
    {
        $owner = Client::factory()->create();
        $reserved = RentalRecord::factory()->reserved()->create(['id_user' => $owner->id_user]);
        $returned = RentalRecord::factory()->returned()->create(['id_user' => $owner->id_user]);

        $this->assertTrue(Gate::forUser($owner)->allows('view', $reserved));
        $this->assertTrue(Gate::forUser($owner)->allows('cancel', $reserved));
        $this->assertTrue(Gate::forUser($owner)->allows('extend', $reserved));
        $this->assertTrue(Gate::forUser($owner)->allows('requestSupport', $reserved));
        $this->assertTrue(Gate::forUser($owner)->allows('return', $reserved));
        $this->assertFalse(Gate::forUser($owner)->allows('forceUpdate', $reserved));

        // Returned rentals cannot be cancelled by client
        $this->assertFalse(Gate::forUser($owner)->allows('cancel', $returned));
    }

    public function test_other_client_cannot_view_or_act_on_another_clients_rental(): void
    {
        $owner = Client::factory()->create();
        $other = Client::factory()->create();
        $rental = RentalRecord::factory()->reserved()->create(['id_user' => $owner->id_user]);

        $this->assertFalse(Gate::forUser($other)->allows('view', $rental));
        $this->assertFalse(Gate::forUser($other)->allows('cancel', $rental));
        $this->assertFalse(Gate::forUser($other)->allows('extend', $rental));
        $this->assertFalse(Gate::forUser($other)->allows('requestSupport', $rental));
        $this->assertFalse(Gate::forUser($other)->allows('return', $rental));
        $this->assertFalse(Gate::forUser($other)->allows('forceUpdate', $rental));
    }

    public function test_admin_permissions_on_rental_record(): void
    {
        $rental = RentalRecord::factory()->reserved()->create();

        $readOnly = Admin::factory()->readOnly()->create();
        $partial = Admin::factory()->partial()->create();
        $full = Admin::factory()->full()->create();

        foreach ([$readOnly, $partial, $full] as $admin) {
            $this->assertTrue(Gate::forUser($admin)->allows('view', $rental));
            $this->assertFalse(Gate::forUser($admin)->allows('extend', $rental));
            $this->assertFalse(Gate::forUser($admin)->allows('requestSupport', $rental));
            $this->assertFalse(Gate::forUser($admin)->allows('return', $rental));
        }

        $this->assertFalse(Gate::forUser($readOnly)->allows('forceUpdate', $rental));
        $this->assertFalse(Gate::forUser($partial)->allows('forceUpdate', $rental));
        $this->assertTrue(Gate::forUser($full)->allows('forceUpdate', $rental));

        $this->assertFalse(Gate::forUser($readOnly)->allows('cancel', $rental));
        $this->assertFalse(Gate::forUser($partial)->allows('cancel', $rental));
        $this->assertTrue(Gate::forUser($full)->allows('cancel', $rental));
    }

    public function test_client_policy_view_and_update(): void
    {
        $target = Client::factory()->create();
        $other = Client::factory()->create();
        $readOnly = Admin::factory()->readOnly()->create();
        $partial = Admin::factory()->partial()->create();
        $full = Admin::factory()->full()->create();

        $this->assertTrue(Gate::forUser($target)->allows('view', $target));
        $this->assertTrue(Gate::forUser($target)->allows('update', $target));

        $this->assertFalse(Gate::forUser($other)->allows('view', $target));
        $this->assertFalse(Gate::forUser($other)->allows('update', $target));

        $this->assertTrue(Gate::forUser($readOnly)->allows('view', $target));
        $this->assertFalse(Gate::forUser($readOnly)->allows('update', $target));

        $this->assertTrue(Gate::forUser($partial)->allows('view', $target));
        $this->assertFalse(Gate::forUser($partial)->allows('update', $target));

        $this->assertTrue(Gate::forUser($full)->allows('view', $target));
        $this->assertTrue(Gate::forUser($full)->allows('update', $target));
    }
}
