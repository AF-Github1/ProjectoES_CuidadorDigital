<?php

namespace App\Http\Controllers\Medication;

use App\Http\Controllers\Controller;
use App\Http\Requests\Schedule\StoreScheduleRequest;
use App\Http\Requests\Schedule\UpdateScheduleRequest;
use App\Models\Nucleus;
use App\Models\Schedule;
use App\Services\ScheduleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ScheduleController extends Controller
{
    public function __construct(
        private readonly ScheduleService $scheduleService,
    ) {}

    public function create(Request $request): View|RedirectResponse
    {
        /** @var Nucleus|null $nucleus */
        $nucleus = $request->attributes->get('current_nucleus');
        if ($nucleus === null) {
            return redirect()->route('home')->with('info', 'Associe-se a um núcleo para criar regimes.');
        }

        Gate::authorize('manageSchedules', $nucleus);

        return view('schedules.create', [
            'nucleus' => $nucleus,
            'medications' => $nucleus->medications()->orderBy('name')->get(),
        ]);
    }

    public function store(StoreScheduleRequest $request): RedirectResponse|JsonResponse
    {
        $nucleus = $this->requireNucleus($request);
        Gate::authorize('manageSchedules', $nucleus);

        $schedule = $this->scheduleService->create($nucleus, $request->validated());

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Regime de medicação criado com sucesso.',
                'schedule_id' => $schedule->id,
            ], 201);
        }

        return redirect()
            ->route('inventory.index', ['tab' => 'regimes'])
            ->with('status', 'Regime de medicação criado com sucesso.');
    }

    public function update(UpdateScheduleRequest $request, Schedule $schedule): RedirectResponse|JsonResponse
    {
        $nucleus = $this->requireNucleus($request);

        if ($schedule->nucleus_id !== $nucleus->id) {
            abort(403, 'Não tem permissão para alterar este regime.');
        }

        Gate::authorize('manageSchedules', $nucleus);

        $updated = $this->scheduleService->update($schedule, $request->validated());

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Regime atualizado com sucesso.',
                'schedule_id' => $updated->id,
                'is_active' => $updated->is_active,
            ]);
        }

        return redirect()
            ->route('inventory.index', ['tab' => 'regimes'])
            ->with('status', 'Regime atualizado com sucesso.');
    }

    public function destroy(Request $request, Schedule $schedule): RedirectResponse|JsonResponse
    {
        $nucleus = $this->requireNucleus($request);

        if ($schedule->nucleus_id !== $nucleus->id) {
            abort(403, 'Não tem permissão para remover este regime.');
        }

        Gate::authorize('manageSchedules', $nucleus);

        $id = $schedule->id;
        $this->scheduleService->delete($schedule);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Regime removido com sucesso.',
                'deleted_id' => $id,
            ]);
        }

        return redirect()
            ->route('inventory.index', ['tab' => 'regimes'])
            ->with('status', 'Regime removido com sucesso.');
    }
}
