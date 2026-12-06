<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Biometric\StoreMetricConfigRequest;
use App\Http\Requests\Biometric\UpdateMetricConfigRequest;
use App\Http\Resources\MetricConfigResource;
use App\Http\Resources\MetricRecordResource;
use App\Models\MetricConfig;
use App\Models\MetricRecord;
use App\Models\Nucleus;
use App\Services\BiometricService;
use App\Support\DateRangeResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class MetricConfigController extends Controller
{
    public function __construct(
        private readonly BiometricService $biometricService,
    ) {}

    public function index(Nucleus $nucleus): AnonymousResourceCollection
    {
        Gate::authorize('view', $nucleus);

        return MetricConfigResource::collection($nucleus->metricConfigs()->orderBy('metric_type')->get());
    }

    public function store(StoreMetricConfigRequest $request, Nucleus $nucleus): JsonResponse
    {
        Gate::authorize('manageMetrics', $nucleus);

        $config = $this->biometricService->createConfig($nucleus, $request->validated());

        return (new MetricConfigResource($config))
            ->response()
            ->setStatusCode(201);
    }

    public function update(
        UpdateMetricConfigRequest $request,
        Nucleus $nucleus,
        MetricConfig $metricConfig,
    ): MetricConfigResource {
        Gate::authorize('manageMetrics', $nucleus);

        if ($metricConfig->nucleus_id !== $nucleus->id) {
            abort(404);
        }

        $updated = $this->biometricService->updateConfig($metricConfig, $request->validated());

        return new MetricConfigResource($updated);
    }

    public function destroy(Nucleus $nucleus, MetricConfig $metricConfig): Response
    {
        Gate::authorize('manageMetrics', $nucleus);

        if ($metricConfig->nucleus_id !== $nucleus->id) {
            abort(404);
        }

        $this->biometricService->deleteConfig($metricConfig);

        return response()->noContent();
    }

    public function records(Request $request, Nucleus $nucleus): AnonymousResourceCollection
    {
        Gate::authorize('view', $nucleus);

        $from = DateRangeResolver::parseDate($request->query('from'))?->startOfDay();
        $to = DateRangeResolver::parseDate($request->query('to'))?->endOfDay();
        $metricConfigId = $request->query('metric_config_id');
        $limit = min(200, max(1, (int) $request->query('limit', 100)));

        $records = MetricRecord::query()
            ->where('nucleus_id', $nucleus->id)
            ->when(is_numeric($metricConfigId), fn ($q) => $q->where('metric_config_id', (int) $metricConfigId))
            ->when($request->has('irregular'), fn ($q) => $q->where('is_irregular', $request->boolean('irregular')))
            ->when($from !== null, fn ($q) => $q->where('recorded_at', '>=', $from))
            ->when($to !== null, fn ($q) => $q->where('recorded_at', '<=', $to))
            ->orderByDesc('recorded_at')
            ->limit($limit)
            ->get();

        return MetricRecordResource::collection($records);
    }
}
