<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Medication\ConfirmScheduleConsumptionRequest;
use App\Http\Resources\DoseLogResource;
use App\Models\Nucleus;
use App\Models\Schedule;
use App\Services\ConsumptionService;
use Illuminate\Support\Facades\Gate;

class ConsumptionController extends Controller
{
    public function __construct(
        private readonly ConsumptionService $consumptionService,
    ) {}

    public function store(
        ConfirmScheduleConsumptionRequest $request,
        Nucleus $nucleus,
        Schedule $schedule,
    ): DoseLogResource {
        Gate::authorize('confirmDose', $nucleus);

        if ($schedule->nucleus_id !== $nucleus->id) {
            abort(404);
        }

        $validated = $request->validated();

        $doseLog = $this->consumptionService->confirmScheduleConsumption(
            nucleus: $nucleus,
            schedule: $schedule,
            actor: $request->user(),
            medicationId: isset($validated['medication_id']) ? (int) $validated['medication_id'] : null,
            doseLogId: isset($validated['dose_log_id']) ? (int) $validated['dose_log_id'] : null,
            consumedDose: isset($validated['consumed_dose']) ? (float) $validated['consumed_dose'] : null,
        );

        return new DoseLogResource($doseLog);
    }
}
