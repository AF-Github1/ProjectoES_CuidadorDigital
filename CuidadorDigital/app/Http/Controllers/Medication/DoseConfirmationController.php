<?php

namespace App\Http\Controllers\Medication;

use App\Http\Controllers\Controller;
use App\Http\Requests\Medication\ConfirmDoseRequest;
use App\Models\DoseLog;
use App\Services\ConsumptionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class DoseConfirmationController extends Controller
{
    public function __construct(
        private readonly ConsumptionService $consumptionService,
    ) {}

    public function store(ConfirmDoseRequest $request, DoseLog $doseLog): RedirectResponse
    {
        $nucleus = $doseLog->nucleus;

        Gate::authorize('confirmDose', $nucleus);

        $consumedDose = $request->validated('consumed_dose');

        $confirmed = $this->consumptionService->confirmDose(
            $doseLog,
            $request->user(),
            $consumedDose !== null ? (float) $consumedDose : null,
        );

        return back()->with(
            'status',
            "Toma de {$confirmed->medication->name} confirmada com sucesso."
        );
    }
}
