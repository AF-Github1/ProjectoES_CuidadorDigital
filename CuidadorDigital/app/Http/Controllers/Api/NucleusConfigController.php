<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Nucleus\UpdateNucleusConfigRequest;
use App\Http\Resources\NucleusConfigResource;
use App\Models\Nucleus;
use App\Services\NucleusConfigService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class NucleusConfigController extends Controller
{
    public function __construct(
        private readonly NucleusConfigService $configService,
    ) {}

    public function show(Request $request, Nucleus $nucleus): JsonResponse
    {
        Gate::authorize('view', $nucleus);
        $nucleus->loadMissing('config');

        $payload = [
            'nucleus_id' => $nucleus->id,
            'nucleus_name' => $nucleus->name,
            'config' => $nucleus->config ? new NucleusConfigResource($nucleus->config) : null,
        ];

        if ($request->user()->can('manageConfig', $nucleus)) {
            $payload['device_api_token'] = $nucleus->device_api_token;
        }

        return response()->json($payload);
    }

    public function update(UpdateNucleusConfigRequest $request, Nucleus $nucleus): JsonResponse
    {
        Gate::authorize('manageConfig', $nucleus);

        $config = $this->configService->update($nucleus, $request->validated());

        return response()->json([
            'nucleus_id' => $nucleus->id,
            'nucleus_name' => $nucleus->fresh()->name,
            'config' => new NucleusConfigResource($config),
        ]);
    }
}
