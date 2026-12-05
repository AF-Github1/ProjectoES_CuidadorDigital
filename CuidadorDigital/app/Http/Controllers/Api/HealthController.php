<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class HealthController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $databaseCheck = $this->checkDatabase();
        $cacheCheck = $this->checkCache();
        $queueCheck = [
            'status' => 'ok',
            'connection' => (string) config('queue.default'),
        ];

        $healthy = $databaseCheck['status'] === 'ok' && $cacheCheck['status'] === 'ok';

        return response()->json([
            'status' => $healthy ? 'ok' : 'degraded',
            'service' => 'cuidador-digital',
            'timestamp' => now()->toIso8601String(),
            'checks' => [
                'database' => $databaseCheck,
                'cache' => $cacheCheck,
                'queue' => $queueCheck,
            ],
        ], $healthy ? 200 : 503);
    }

    /**
     * @return array{status: string, latency_ms?: float}
     */
    private function checkDatabase(): array
    {
        $startedAt = hrtime(true);

        try {
            DB::select('SELECT 1');

            return [
                'status' => 'ok',
                'latency_ms' => round((hrtime(true) - $startedAt) / 1_000_000, 2),
            ];
        } catch (Throwable $e) {
            Log::error('Health check database probe failed.', [
                'check' => 'database',
                'error' => $e->getMessage(),
            ]);

            return ['status' => 'error'];
        }
    }

    /**
     * @return array{status: string}
     */
    private function checkCache(): array
    {
        $probeKey = 'health:probe';
        $probeValue = 'ok';

        try {
            Cache::put($probeKey, $probeValue, now()->addSeconds(10));

            if (Cache::get($probeKey) !== $probeValue) {
                Log::error('Health check cache probe returned an unexpected value.', [
                    'check' => 'cache',
                ]);

                return ['status' => 'error'];
            }

            return ['status' => 'ok'];
        } catch (Throwable $e) {
            Log::error('Health check cache probe failed.', [
                'check' => 'cache',
                'error' => $e->getMessage(),
            ]);

            return ['status' => 'error'];
        }
    }
}
