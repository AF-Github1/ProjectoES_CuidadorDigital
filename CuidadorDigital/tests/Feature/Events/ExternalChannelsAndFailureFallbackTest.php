<?php

namespace Tests\Feature\Events;

use App\Enums\ChannelType;
use App\Enums\NotificationType;
use App\Jobs\SendExternalChannelAlertJob;
use App\Mail\AlertNotificationMail;
use App\Models\Channel;
use App\Models\Nucleus;
use App\Models\NucleusNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Tests\TestCase;

class ExternalChannelsAndFailureFallbackTest extends TestCase
{
    use RefreshDatabase;

    public function test_email_channel_sends_portuguese_alert_mail(): void
    {
        Mail::fake();

        $nucleus = Nucleus::factory()->create(['name' => 'Núcleo de Teste']);
        $channel = Channel::factory()->create([
            'nucleus_id' => $nucleus->id,
            'channel_type' => ChannelType::Email,
            'address' => 'alertas@cuidadordigital.store',
        ]);
        $notification = NucleusNotification::factory()->alert()->create([
            'nucleus_id' => $nucleus->id,
        ]);

        (new SendExternalChannelAlertJob($channel, $notification))->handle();

        Mail::assertSent(AlertNotificationMail::class, function (AlertNotificationMail $mail) use ($channel): bool {
            return $mail->hasTo($channel->address);
        });
    }

    public function test_webhook_channel_sends_signed_json_post(): void
    {
        Http::fake([
            'https://hooks.exemplo.pt/*' => Http::response(['ok' => true], 200),
        ]);

        $nucleus = Nucleus::factory()->create(['name' => 'Núcleo de Teste']);
        $channel = Channel::factory()->webhook()->create([
            'nucleus_id' => $nucleus->id,
            'address' => 'https://hooks.exemplo.pt/alertas',
        ]);
        $notification = NucleusNotification::factory()->alert()->create([
            'nucleus_id' => $nucleus->id,
        ]);

        (new SendExternalChannelAlertJob($channel, $notification))->handle();

        Http::assertSent(function (HttpClientRequest $request) use ($notification): bool {
            $expectedSig = hash_hmac('sha256', $request->body(), (string) config('app.key'));

            return $request->url() === 'https://hooks.exemplo.pt/alertas'
                && $request->hasHeader('X-Cuidador-Event', $notification->event_type->value)
                && $request->hasHeader('X-Cuidador-Signature', $expectedSig);
        });
    }

    public function test_failed_webhook_creates_in_app_channel_failure_notification_without_looping(): void
    {
        Http::fake([
            '*' => Http::response('Upstream error', 500),
        ]);

        $nucleus = Nucleus::factory()->create();
        $channel = Channel::factory()->webhook()->create([
            'nucleus_id' => $nucleus->id,
            'address' => 'https://hooks.exemplo.pt/falha',
        ]);
        $notification = NucleusNotification::factory()->alert()->create([
            'nucleus_id' => $nucleus->id,
        ]);

        $job = new SendExternalChannelAlertJob($channel, $notification);
        $job->failed(new RuntimeException('HTTP 500 Upstream error'));

        $this->assertNotNull($channel->fresh()->last_error);
        $this->assertTrue($notification->fresh()->external_delivery_failed);

        $this->assertDatabaseHas('notifications', [
            'nucleus_id' => $nucleus->id,
            'event_type' => NotificationType::ChannelFailure->value,
        ]);

        // Must NOT trigger another external HTTP call for the failure notification
        Http::assertNothingSent();
    }
}
