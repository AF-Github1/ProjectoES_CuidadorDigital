<?php

namespace App\Http\Controllers\Medication;

use App\Http\Controllers\Controller;
use App\Http\Requests\Medication\ConfirmDoseRequest;
use App\Models\DoseLog;
use App\Services\ConsumptionService;
use App\Support\DateRangeResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class DoseConfirmationController extends Controller
{
    public function __construct(
        private readonly ConsumptionService $consumptionService,
    ) {}

    public function store(ConfirmDoseRequest $request, DoseLog $doseLog): RedirectResponse|JsonResponse
    {
        $nucleus = $doseLog->nucleus;

        Gate::authorize('confirmDose', $nucleus);

        $consumedDose = $request->validated('consumed_dose');
        $confirmedAt = DateRangeResolver::parseDate($request->validated('confirmed_at'));

        $confirmed = $this->consumptionService->confirmDose(
            $doseLog,
            $request->user(),
            $consumedDose !== null ? (float) $consumedDose : null,
            $confirmedAt,
        );

        $message = "Toma de {$confirmed->medication->name} confirmada com sucesso.";

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'dose_log_id' => $confirmed->id,
                'status' => $confirmed->status->value,
                'consumed_at' => $confirmed->consumed_at?->toIso8601String(),
            ]);
        }

        return back()->with('status', $message);
    }
}
