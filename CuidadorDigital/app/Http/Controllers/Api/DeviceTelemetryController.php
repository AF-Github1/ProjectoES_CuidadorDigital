<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Biometric\IngestLocationRequest;
use App\Http\Requests\Biometric\IngestMetricReadingRequest;
use App\Http\Resources\LocationRecordResource;
use App\Http\Resources\MetricRecordResource;
use App\Models\Nucleus;
use App\Models\User;
use App\Services\BiometricService;
use App\Services\LocationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;

class DeviceTelemetryController extends Controller
{
    public function __construct(
        private readonly BiometricService $biometricService,
        private readonly LocationService $locationService,
    ) {}

    public function storeMetric(IngestMetricReadingRequest $request, User $patient): JsonResponse
    {
        /** @var Nucleus $nucleus */
        $nucleus = $request->attributes->get('device_nucleus');
        $validated = $request->validated();

        $config = null;
        if (! empty($validated['metric_config_id'])) {
            $config = $nucleus->metricConfigs()
                ->where('is_active', true)
                ->find($validated['metric_config_id']);
        } elseif (! empty($validated['metric_type'])) {
            $needle = mb_strtolower(trim((string) $validated['metric_type']));
            $config = $nucleus->metricConfigs()
                ->where('is_active', true)
                ->get()
                ->first(fn ($item) => mb_strtolower($item->metric_type) === $needle);
        }

        if ($config === null) {
            return response()->json([
                'message' => 'Configuração de métrica ativa não encontrada neste núcleo.',
            ], 404);
        }

        $recordedAt = ! empty($validated['recorded_at'])
            ? Carbon::parse($validated['recorded_at'])->setTimezone(config('app.timezone'))
            : null;

        $record = $this->biometricService->recordReading(
            $nucleus,
            $config,
            (float) $validated['value'],
            $recordedAt,
        );

        return (new MetricRecordResource($record))
            ->response()
            ->setStatusCode(201);
    }

    public function storeLocation(IngestLocationRequest $request, User $patient): JsonResponse
    {
        /** @var Nucleus $nucleus */
        $nucleus = $request->attributes->get('device_nucleus');
        $validated = $request->validated();

        $recordedAt = ! empty($validated['recorded_at'])
            ? Carbon::parse($validated['recorded_at'])->setTimezone(config('app.timezone'))
            : null;

        $record = $this->locationService->recordLocation(
            $nucleus,
            (float) $validated['latitude'],
            (float) $validated['longitude'],
            (string) $validated['location_name'],
            $recordedAt,
        );

        return (new LocationRecordResource($record))
            ->response()
            ->setStatusCode(201);
    }
}
