<?php

namespace Tests\Feature\Notifications;

use App\Enums\NotificationStatus;
use App\Enums\NucleusPermission;
use App\Models\Nucleus;
use App\Models\NucleusMember;
use App\Models\NucleusNotification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationResolutionTest extends TestCase
{
    use RefreshDatabase;

    public function test_editor_can_resolve_any_notification(): void
    {
        $editor = User::factory()->caregiver()->create();
        $nucleus = Nucleus::factory()->create();
        NucleusMember::factory()->edit()->create([
            'nucleus_id' => $nucleus->id,
            'user_id' => $editor->id,
        ]);

        $notification = NucleusNotification::factory()->alert()->create([
            'nucleus_id' => $nucleus->id,
            'status' => NotificationStatus::Pending,
        ]);

        $this->actingAs($editor)
            ->from('/notificacoes')
            ->patch(route('notifications.update', $notification), ['status' => 'resolved'])
            ->assertRedirect('/notificacoes');

        $notification->refresh();
        $this->assertSame(NotificationStatus::Resolved, $notification->status);
        $this->assertSame($editor->id, $notification->resolved_by);
        $this->assertNotNull($notification->resolved_at);
    }

    public function test_basic_caregiver_cannot_resolve_notification(): void
    {
        $basicCaregiver = User::factory()->caregiver()->create();
        $nucleus = Nucleus::factory()->create();
        NucleusMember::factory()->create([
            'nucleus_id' => $nucleus->id,
            'user_id' => $basicCaregiver->id,
            'permission' => NucleusPermission::Basic,
        ]);

        $notification = NucleusNotification::factory()->alert()->create([
            'nucleus_id' => $nucleus->id,
            'status' => NotificationStatus::Pending,
        ]);

        $this->actingAs($basicCaregiver)
            ->patch(route('notifications.update', $notification), ['status' => 'resolved'])
            ->assertForbidden();

        $this->assertSame(NotificationStatus::Pending, $notification->fresh()->status);
    }

    public function test_notifications_index_filters_by_status_and_alerts(): void
    {
        $user = User::factory()->patient()->create();
        $nucleus = Nucleus::factory()->create([
            'patient_id' => $user->id,
            'super_admin_id' => $user->id,
        ]);
        NucleusMember::factory()->superAdmin()->create([
            'nucleus_id' => $nucleus->id,
            'user_id' => $user->id,
        ]);

        NucleusNotification::factory()->create([
            'nucleus_id' => $nucleus->id,
            'message' => 'Info confirmada',
            'status' => NotificationStatus::Unread,
        ]);
        NucleusNotification::factory()->alert()->create([
            'nucleus_id' => $nucleus->id,
            'message' => 'Alerta pendente crítico',
            'status' => NotificationStatus::Pending,
        ]);

        $this->actingAs($user)
            ->get(route('notifications.index', ['status' => 'pending', 'alerts' => 1]))
            ->assertOk()
            ->assertSee('Alerta pendente crítico')
            ->assertDontSee('Info confirmada');
    }
}
