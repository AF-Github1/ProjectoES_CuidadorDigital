<?php

namespace Tests\Feature\Live;

use App\Models\Nucleus;
use App\Models\NucleusMember;
use App\Models\NucleusNotification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Broadcast;
use Tests\TestCase;

class BroadcastChannelAuthAndLiveStateTest extends TestCase
{
    use RefreshDatabase;

    public function test_member_can_poll_live_state_endpoint_and_receive_new_notifications_since_timestamp(): void
    {
        $patient = User::factory()->patient()->create();
        $nucleus = Nucleus::factory()->create([
            'patient_id' => $patient->id,
            'super_admin_id' => $patient->id,
        ]);
        NucleusMember::factory()->superAdmin()->create([
            'nucleus_id' => $nucleus->id,
            'user_id' => $patient->id,
        ]);

        NucleusNotification::factory()->create([
            'nucleus_id' => $nucleus->id,
            'message' => 'Notificação antiga',
            'occurred_at' => now()->subHour(),
        ]);

        $recent = NucleusNotification::factory()->alert()->create([
            'nucleus_id' => $nucleus->id,
            'message' => 'Alerta recente de toma',
            'occurred_at' => now()->subMinutes(2),
        ]);

        $since = now()->subMinutes(10)->toIso8601String();

        $this->actingAs($patient)
            ->getJson(route('nuclei.live-state', ['nucleus' => $nucleus, 'since' => $since]))
            ->assertOk()
            ->assertJsonStructure([
                'server_time',
                'unread_count',
                'new_notifications',
                'hero' => ['state', 'time', 'medication_name', 'dose_text', 'elapsed_label', 'dose_log_id'],
                'doses_today',
                'patient_status' => ['primary_metric', 'location', 'device_status', 'device_label'],
            ])
            ->assertJsonCount(1, 'new_notifications')
            ->assertJsonPath('new_notifications.0.id', $recent->id)
            ->assertJsonPath('new_notifications.0.message', 'Alerta recente de toma');
    }

    public function test_non_member_is_denied_403_on_live_state_endpoint(): void
    {
        $outsider = User::factory()->caregiver()->create();
        $nucleus = Nucleus::factory()->create();

        $this->actingAs($outsider)
            ->getJson(route('nuclei.live-state', $nucleus))
            ->assertForbidden();
    }

    public function test_broadcast_channel_authorizes_only_nucleus_members(): void
    {
        $member = User::factory()->caregiver()->create();
        $outsider = User::factory()->caregiver()->create();
        $nucleus = Nucleus::factory()->create();

        NucleusMember::factory()->edit()->create([
            'nucleus_id' => $nucleus->id,
            'user_id' => $member->id,
        ]);

        $channels = Broadcast::getChannels();
        $this->assertArrayHasKey('nucleus.{nucleusId}', $channels);

        $authorizer = $channels['nucleus.{nucleusId}'];

        $this->assertFalse($authorizer($outsider, $nucleus->id));
        $this->assertTrue($authorizer($member, $nucleus->id));
    }
}
