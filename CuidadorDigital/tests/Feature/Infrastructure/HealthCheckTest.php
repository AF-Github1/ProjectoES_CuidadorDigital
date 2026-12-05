<?php

namespace Tests\Feature\Infrastructure;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Tests\TestCase;

class HealthCheckTest extends TestCase
{
    use RefreshDatabase;

    public function test_up_endpoint_returns_ok(): void
    {
        $response = $this->get('/up');

        $response->assertOk();
    }

    public function test_api_health_endpoint_returns_healthy_json_structure(): void
    {
        $response = $this->getJson('/api/health');

        $response->assertOk()
            ->assertJsonStructure([
                'status',
                'service',
                'timestamp',
                'checks' => [
                    'database' => ['status', 'latency_ms'],
                    'cache' => ['status'],
                    'queue' => ['status', 'connection'],
                ],
            ])
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('service', 'cuidador-digital')
            ->assertJsonPath('checks.database.status', 'ok')
            ->assertJsonPath('checks.cache.status', 'ok')
            ->assertJsonPath('checks.queue.status', 'ok')
            ->assertJsonPath('checks.queue.connection', config('queue.default'));
    }

    public function test_api_health_attaches_x_request_id_header_and_preserves_incoming_id(): void
    {
        $generatedResponse = $this->getJson('/api/health');
        $generatedResponse->assertOk();

        $generatedId = $generatedResponse->headers->get('X-Request-Id');
        $this->assertNotNull($generatedId);
        $this->assertTrue(Str::isUuid($generatedId));

        $incomingId = 'req-trace-12345';
        $preservedResponse = $this->withHeaders([
            'X-Request-Id' => $incomingId,
        ])->getJson('/api/health');

        $preservedResponse->assertOk()
            ->assertHeader('X-Request-Id', $incomingId);
    }

    public function test_api_health_returns_degraded_status_when_cache_fails(): void
    {
        Cache::shouldReceive('put')->once()->andThrow(new \RuntimeException('Cache unavailable'));

        $response = $this->getJson('/api/health');

        $response->assertStatus(503)
            ->assertJsonPath('status', 'degraded')
            ->assertJsonPath('checks.database.status', 'ok')
            ->assertJsonPath('checks.cache.status', 'error');
    }
}
