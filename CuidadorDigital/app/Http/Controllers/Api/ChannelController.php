<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Channel\StoreChannelRequest;
use App\Http\Resources\ChannelResource;
use App\Models\Channel;
use App\Models\Nucleus;
use App\Services\ChannelService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class ChannelController extends Controller
{
    public function __construct(
        private readonly ChannelService $channelService,
    ) {}

    public function index(Nucleus $nucleus): AnonymousResourceCollection
    {
        Gate::authorize('manageChannels', $nucleus);

        return ChannelResource::collection($nucleus->channels()->orderByDesc('id')->get());
    }

    public function store(StoreChannelRequest $request, Nucleus $nucleus): JsonResponse
    {
        Gate::authorize('manageChannels', $nucleus);

        $channel = $this->channelService->create($nucleus, $request->validated());

        return (new ChannelResource($channel))
            ->response()
            ->setStatusCode(201);
    }

    public function destroy(Nucleus $nucleus, Channel $channel): Response
    {
        Gate::authorize('manageChannels', $nucleus);

        if ($channel->nucleus_id !== $nucleus->id) {
            abort(404);
        }

        $this->channelService->delete($channel);

        return response()->noContent();
    }
}
