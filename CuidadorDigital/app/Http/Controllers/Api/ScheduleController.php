<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Schedule\StoreScheduleRequest;
use App\Http\Requests\Schedule\UpdateScheduleRequest;
use App\Http\Resources\ScheduleResource;
use App\Models\Nucleus;
use App\Models\Schedule;
use App\Services\ScheduleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class ScheduleController extends Controller
{
    public function __construct(
        private readonly ScheduleService $scheduleService,
    ) {}

    public function index(Request $request, Nucleus $nucleus): AnonymousResourceCollection
    {
        Gate::authorize('view', $nucleus);

        $schedules = $nucleus->schedules()
            ->with('medications')
            ->when($request->has('active'), fn ($q) => $q->where('is_active', $request->boolean('active')))
            ->orderBy('id')
            ->get();

        return ScheduleResource::collection($schedules);
    }

    public function store(StoreScheduleRequest $request, Nucleus $nucleus): JsonResponse
    {
        Gate::authorize('manageSchedules', $nucleus);

        $schedule = $this->scheduleService->create($nucleus, $request->validated());

        return (new ScheduleResource($schedule))
            ->response()
            ->setStatusCode(201);
    }

    public function update(UpdateScheduleRequest $request, Nucleus $nucleus, Schedule $schedule): ScheduleResource
    {
        Gate::authorize('manageSchedules', $nucleus);

        if ($schedule->nucleus_id !== $nucleus->id) {
            abort(404);
        }

        $updated = $this->scheduleService->update($schedule, $request->validated());

        return new ScheduleResource($updated);
    }

    public function destroy(Nucleus $nucleus, Schedule $schedule): Response
    {
        Gate::authorize('manageSchedules', $nucleus);

        if ($schedule->nucleus_id !== $nucleus->id) {
            abort(404);
        }

        $this->scheduleService->delete($schedule);

        return response()->noContent();
    }
}
