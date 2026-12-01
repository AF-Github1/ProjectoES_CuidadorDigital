<?php

namespace Tests\Feature\Admin;

use App\Enums\RentalStatus;
use App\Models\Admin;
use App\Models\Client;
use App\Models\RentalRecord;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminClientTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_admin_profiles_can_view_index_and_client_show_with_isolated_data(): void
    {
        $clientA = Client::factory()->create(['name' => 'Cliente Alfa']);
        $clientB = Client::factory()->create(['name' => 'Cliente Beta']);

        $rentalA = RentalRecord::factory()->create([
            'id_user' => $clientA->id_user,
            'order_status' => RentalStatus::Returned,
            'rental_date' => now()->subDays(5)->toDateString(),
            'max_return_date' => now()->subDays(2)->toDateString(),
            'return_date' => now()->subDays(2)->toDateString(),
            'price' => 450.00,
        ]);
        $rentalB = RentalRecord::factory()->create([
            'id_user' => $clientB->id_user,
            'order_status' => RentalStatus::Returned,
            'rental_date' => now()->subDays(5)->toDateString(),
            'max_return_date' => now()->subDays(2)->toDateString(),
            'return_date' => now()->subDays(2)->toDateString(),
            'price' => 999.00,
        ]);

        foreach ([
            Admin::factory()->full()->create(),
            Admin::factory()->partial()->create(),
            Admin::factory()->readOnly()->create(),
        ] as $admin) {
            $this->actingAs($admin, 'admin')
                ->get(route('admin.clients.index'))
                ->assertStatus(200)
                ->assertSee('Cliente Alfa')
                ->assertSee('Cliente Beta');

            $show = $this->actingAs($admin, 'admin')
                ->get(route('admin.clients.show', $clientA));
            $show->assertStatus(200);
            $show->assertSee('Cliente Alfa');
            $show->assertSee('#'.$rentalA->id_record);
            $show->assertSee('450,00 €');
            $show->assertDontSee('#'.$rentalB->id_record);
            $show->assertDontSee('999,00 €');
        }
    }

    public function test_full_admin_can_update_client_and_action_is_logged(): void
    {
        $fullAdmin = Admin::factory()->full()->create();
        $client = Client::factory()->create([
            'name' => 'Nome Inicial',
            'email' => 'inicial@demo.pt',
            'phone' => '911111111',
        ]);

        $this->actingAs($fullAdmin, 'admin')
            ->get(route('admin.clients.edit', $client))
            ->assertStatus(200);

        $this->actingAs($fullAdmin, 'admin')
            ->put(route('admin.clients.update', $client), [
                'name' => 'Nome Corrigido',
                'email' => 'corrigido@demo.pt',
                'phone' => '919999999',
                'address' => 'Rua Direita 10',
            ])
            ->assertRedirect(route('admin.clients.show', $client))
            ->assertSessionHas('success');

        $client->refresh();
        $this->assertSame('Nome Corrigido', $client->name);
        $this->assertSame('corrigido@demo.pt', $client->email);

        $this->assertDatabaseHas('admin_action_history', [
            'id_admin' => $fullAdmin->id_admin,
        ]);
    }

    public function test_partial_and_read_only_admins_get_403_on_client_edit_and_update(): void
    {
        $client = Client::factory()->create();

        foreach ([Admin::factory()->partial()->create(), Admin::factory()->readOnly()->create()] as $admin) {
            $this->actingAs($admin, 'admin')
                ->get(route('admin.clients.edit', $client))
                ->assertStatus(403);

            $this->actingAs($admin, 'admin')
                ->put(route('admin.clients.update', $client), [
                    'name' => 'Bloqueado',
                    'email' => $client->email,
                    'phone' => $client->phone,
                ])
                ->assertStatus(403);
        }
    }

    public function test_email_uniqueness_applies_across_clients_and_admins(): void
    {
        $fullAdmin = Admin::factory()->full()->create(['email' => 'admin-unico@demo.pt']);
        $clientA = Client::factory()->create(['email' => 'clientea@demo.pt']);
        $clientB = Client::factory()->create(['email' => 'clienteb@demo.pt']);

        $this->actingAs($fullAdmin, 'admin')
            ->from(route('admin.clients.edit', $clientA))
            ->put(route('admin.clients.update', $clientA), [
                'name' => $clientA->name,
                'email' => $clientB->email,
                'phone' => $clientA->phone,
            ])
            ->assertSessionHasErrors('email');

        $this->actingAs($fullAdmin, 'admin')
            ->from(route('admin.clients.edit', $clientA))
            ->put(route('admin.clients.update', $clientA), [
                'name' => $clientA->name,
                'email' => $fullAdmin->email,
                'phone' => $clientA->phone,
            ])
            ->assertSessionHasErrors('email');
    }
}
