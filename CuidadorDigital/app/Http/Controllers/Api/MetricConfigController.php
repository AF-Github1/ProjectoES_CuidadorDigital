<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Biometric\StoreMetricConfigRequest;
use App\Http\Resources\MetricConfigResource;
use App\Models\Nucleus;
use App\Services\BiometricService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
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
}
