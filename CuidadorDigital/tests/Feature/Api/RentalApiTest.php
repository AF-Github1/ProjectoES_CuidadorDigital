<?php

namespace Tests\Feature\Api;

use App\Enums\RentalStatus;
use App\Models\Admin;
use App\Models\Client;
use App\Models\Equipment;
use App\Models\RentalRecord;
use App\Models\Specification;
use App\Models\Technician;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RentalApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_client_rental_lifecycle_create_pay_list_own_extend_support_return_and_cancel(): void
    {
        $client = Client::factory()->create(['name' => 'Cliente API']);
        $otherClient = Client::factory()->create();
        $spec = Specification::factory()->create(['time_price' => 100.00]);
        $unit = Equipment::factory()->create(['cat_code' => $spec->cat_code]);
        Technician::factory()->create(['status' => 1]);

        $otherRental = RentalRecord::factory()->create(['id_user' => $otherClient->id_user]);

        Sanctum::actingAs($client);

        // Create (201, pending_payment)
        $from = now()->addDays(2)->toDateString();
        $until = now()->addDays(5)->toDateString();

        $create = $this->postJson('/api/v1/rentals', [
            'pins' => [$unit->pin],
            'from' => $from,
            'until' => $until,
        ]);

        $create->assertStatus(201)
            ->assertJsonPath('data.status', 'pending_payment')
            ->assertJsonStructure([
                'data' => [
                    'id_record',
                    'id_user',
                    'status',
                    'status_label',
                    'rental_date',
                    'max_return_date',
                    'price',
                    'equipment',
                ],
            ])
            ->assertJsonMissing(['password']);

        $rentalId = $create->json('data.id_record');

        // Pay -> reserved
        $pay = $this->postJson("/api/v1/rentals/{$rentalId}/pay", [
            'card_holder' => 'Cliente API',
            'card_number' => '4242 4242 4242 4242',
            'card_expiry' => now()->addYears(2)->format('m/y'),
            'card_cvc' => '123',
        ]);

        $pay->assertStatus(200)
            ->assertJsonPath('rental.status', 'reserved')
            ->assertJsonPath('payment.card_last4', '4242');

        // Another client trying to book same unit for overlapping dates gets 422
        Sanctum::actingAs($otherClient);
        $this->postJson('/api/v1/rentals', [
            'pins' => [$unit->pin],
            'from' => now()->addDays(3)->toDateString(),
            'until' => now()->addDays(4)->toDateString(),
        ])->assertStatus(422);

        // Client lists only own rentals and gets 403 on other's
        Sanctum::actingAs($client);
        $this->getJson('/api/v1/rentals')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id_record', $rentalId);

        $this->getJson('/api/v1/rentals/'.$otherRental->id_record)->assertStatus(403);

        // Support request (201)
        $this->postJson("/api/v1/rentals/{$rentalId}/support", [
            'support_type' => 'avaria',
            'description' => 'Verificação preventiva antes do arranque em obra.',
            'technicians_requested' => 1,
        ])->assertStatus(201)
            ->assertJsonPath('data.type', 'support')
            ->assertJsonPath('data.price', 0);

        // Extend (200)
        $this->postJson("/api/v1/rentals/{$rentalId}/extend", [
            'new_until' => now()->addDays(7)->toDateString(),
            'card_holder' => 'Cliente API',
            'card_number' => '4242 4242 4242 4242',
            'card_expiry' => now()->addYears(2)->format('m/y'),
            'card_cvc' => '123',
        ])->assertStatus(200)
            ->assertJsonPath('order.type', 'extension');

        // Cancel (soft: status cancelled, 200)
        $this->deleteJson("/api/v1/rentals/{$rentalId}")
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'cancelled');
    }

    public function test_admin_cannot_create_rental_and_full_admin_can_force_update(): void
    {
        $full = Admin::factory()->full()->create();
        $partial = Admin::factory()->partial()->create();
        $unit = Equipment::factory()->create();

        Sanctum::actingAs($full);

        // Admin token gets 403 on POST /rentals
        $this->postJson('/api/v1/rentals', [
            'pins' => [$unit->pin],
            'from' => now()->addDays(2)->toDateString(),
            'until' => now()->addDays(4)->toDateString(),
        ])->assertStatus(403);

        $rental = RentalRecord::factory()->create([
            'order_status' => RentalStatus::Returned,
            'rental_date' => '2026-10-01',
            'max_return_date' => '2026-10-05',
            'return_date' => '2026-10-05',
            'price' => 200.00,
        ]);

        // Partial admin gets 403 on force update
        Sanctum::actingAs($partial);
        $this->putJson('/api/v1/rentals/'.$rental->id_record, [
            'rental_date' => '2026-10-01',
            'max_return_date' => '2026-10-06',
            'price' => 250.00,
            'order_status' => 'reserved',
            'reason' => 'Sem permissão',
        ])->assertStatus(403);

        // Full admin force-updates (200) and logs
        Sanctum::actingAs($full);
        $this->putJson('/api/v1/rentals/'.$rental->id_record, [
            'rental_date' => '2026-10-01',
            'max_return_date' => '2026-10-06',
            'return_date' => null,
            'price' => 250.00,
            'order_status' => 'reserved',
            'reason' => 'Ajuste contratual via API',
        ])->assertStatus(200)
            ->assertJsonPath('data.status', 'reserved')
            ->assertJsonPath('data.price', 250);

        $this->assertDatabaseHas('admin_action_history', ['id_admin' => $full->id_admin]);
    }
}
