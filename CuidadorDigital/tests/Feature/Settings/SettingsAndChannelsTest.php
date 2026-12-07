<?php

namespace Tests\Feature\Settings;

use App\Enums\ChannelType;
use App\Models\Nucleus;
use App\Models\NucleusConfig;
use App\Models\NucleusMember;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SettingsAndChannelsTest extends TestCase
{
    use RefreshDatabase;

    public function test_full_admin_can_update_nucleus_notification_config(): void
    {
        $fullAdmin = User::factory()->caregiver()->create();
        $nucleus = Nucleus::factory()->create();
        NucleusConfig::factory()->create(['nucleus_id' => $nucleus->id]);
        NucleusMember::factory()->full()->create([
            'nucleus_id' => $nucleus->id,
            'user_id' => $fullAdmin->id,
        ]);

        $this->actingAs($fullAdmin)->withSession(['active_nucleus_id' => $nucleus->id])->get(route('settings.index'))->assertOk();
        $this->actingAs($fullAdmin)->withSession(['active_nucleus_id' => $nucleus->id])->get(route('settings.notifications.edit'))->assertOk();
        $this->actingAs($fullAdmin)->withSession(['active_nucleus_id' => $nucleus->id])->get(route('settings.members.index'))->assertOk();
        $this->actingAs($fullAdmin)->withSession(['active_nucleus_id' => $nucleus->id])->get(route('settings.invites.index'))->assertOk();

        $this->actingAs($fullAdmin)
            ->withSession(['active_nucleus_id' => $nucleus->id])
            ->patch(route('settings.notifications.update'), [
                'nucleus_name' => 'Núcleo Atualizado',
                'notification_interval_minutes' => 15,
                'notification_retries' => 4,
                'device_timeout_minutes' => 45,
            ])
            ->assertRedirect(route('settings.notifications.edit'));

        $this->assertSame('Núcleo Atualizado', $nucleus->fresh()->name);
        $this->assertSame(15, $nucleus->config->fresh()->notification_interval_minutes);
        $this->assertSame(4, $nucleus->config->fresh()->notification_retries);
        $this->assertSame(45, $nucleus->config->fresh()->device_timeout_minutes);
    }

    public function test_editor_cannot_update_nucleus_config_but_can_manage_external_channels(): void
    {
        $editor = User::factory()->caregiver()->create();
        $nucleus = Nucleus::factory()->create();
        NucleusConfig::factory()->create(['nucleus_id' => $nucleus->id]);
        NucleusMember::factory()->edit()->create([
            'nucleus_id' => $nucleus->id,
            'user_id' => $editor->id,
        ]);

        $this->actingAs($editor)
            ->withSession(['active_nucleus_id' => $nucleus->id])
            ->patch(route('settings.notifications.update'), [
                'notification_interval_minutes' => 20,
                'notification_retries' => 2,
                'device_timeout_minutes' => 60,
            ])
            ->assertForbidden();

        $this->actingAs($editor)->withSession(['active_nucleus_id' => $nucleus->id])->get(route('settings.channels.index'))->assertOk();

        $this->actingAs($editor)
            ->withSession(['active_nucleus_id' => $nucleus->id])
            ->post(route('settings.channels.store'), [
                'channel_type' => ChannelType::Email->value,
                'label' => 'Família',
                'address' => 'familia@cuidadordigital.store',
            ])
            ->assertRedirect(route('settings.channels.index'));

        $this->assertDatabaseHas('channels', [
            'nucleus_id' => $nucleus->id,
            'address' => 'familia@cuidadordigital.store',
        ]);
    }

    public function test_settings_json_export_excludes_secrets_and_passwords(): void
    {
        $patient = User::factory()->patient()->create();
        $nucleus = Nucleus::factory()->create([
            'patient_id' => $patient->id,
            'super_admin_id' => $patient->id,
            'device_api_token' => 'SUPER_SECRET_DEVICE_TOKEN_1234567890',
        ]);
        NucleusConfig::factory()->create(['nucleus_id' => $nucleus->id]);
        NucleusMember::factory()->superAdmin()->create([
            'nucleus_id' => $nucleus->id,
            'user_id' => $patient->id,
        ]);

        $response = $this->actingAs($patient)->get(route('settings.export'));

        $response->assertOk();
        $raw = $response->getContent();
        $this->assertStringNotContainsString('SUPER_SECRET_DEVICE_TOKEN_1234567890', $raw);
        $this->assertStringNotContainsString('device_api_token', $raw);
        $this->assertStringNotContainsString('password', $raw);
        $this->assertStringContainsString($nucleus->name, $raw);
    }
}
