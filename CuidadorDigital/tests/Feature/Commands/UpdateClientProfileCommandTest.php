<?php

namespace Tests\Feature\Commands;

use App\Commands\CommandInvoker;
use App\Commands\UpdateClientProfileCommand;
use App\Models\Admin;
use App\Models\Client;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UpdateClientProfileCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_updates_client_profile_and_logs_admin_action(): void
    {
        $admin = Admin::factory()->full()->create();
        $client = Client::factory()->create([
            'name' => 'Nome Antigo',
            'phone' => '911111111',
            'password' => 'password',
        ]);

        $updated = app(CommandInvoker::class)->run(
            new UpdateClientProfileCommand($client, [
                'name' => 'Nome Novo',
                'phone' => '969999999',
                'password' => '',
            ]),
            $admin
        );

        $this->assertSame('Nome Novo', $updated->name);
        $this->assertSame('969999999', $updated->phone);
        $this->assertTrue(Hash::check('password', $updated->password)); // blank password kept existing
        $this->assertDatabaseCount('admin_action_history', 1);
    }
}
