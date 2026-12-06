<?php

namespace App\Http\Controllers\Medication;

use App\Http\Controllers\Controller;
use App\Http\Requests\Schedule\StoreScheduleRequest;
use App\Http\Requests\Schedule\UpdateScheduleRequest;
use App\Models\Nucleus;
use App\Models\Schedule;
use App\Services\ScheduleService;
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

    public function store(StoreScheduleRequest $request): RedirectResponse
    {
        $nucleus = $this->requireNucleus($request);
        Gate::authorize('manageSchedules', $nucleus);

        $this->scheduleService->create($nucleus, $request->validated());

        return redirect()
            ->route('inventory.index', ['tab' => 'regimes'])
            ->with('status', 'Regime de medicação criado com sucesso.');
    }

    public function update(UpdateScheduleRequest $request, Schedule $schedule): RedirectResponse
    {
        $nucleus = $this->requireNucleus($request);

        if ($schedule->nucleus_id !== $nucleus->id) {
            abort(403, 'Não tem permissão para alterar este regime.');
        }

        Gate::authorize('manageSchedules', $nucleus);

        $this->scheduleService->update($schedule, $request->validated());

        return redirect()
            ->route('inventory.index', ['tab' => 'regimes'])
            ->with('status', 'Regime atualizado com sucesso.');
    }

    public function destroy(Request $request, Schedule $schedule): RedirectResponse
    {
        $nucleus = $this->requireNucleus($request);

        if ($schedule->nucleus_id !== $nucleus->id) {
            abort(403, 'Não tem permissão para remover este regime.');
        }

        Gate::authorize('manageSchedules', $nucleus);

        $this->scheduleService->delete($schedule);

        return redirect()
            ->route('inventory.index', ['tab' => 'regimes'])
            ->with('status', 'Regime removido com sucesso.');
    }

    private function requireNucleus(Request $request): Nucleus
    {
        /** @var Nucleus|null $nucleus */
        $nucleus = $request->attributes->get('current_nucleus');

        if ($nucleus === null) {
            abort(403, 'Não existe nenhum núcleo ativo selecionado.');
        }

        return $nucleus;
    }
}
