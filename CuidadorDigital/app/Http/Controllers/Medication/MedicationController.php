<?php

namespace App\Http\Controllers\Medication;

use App\Http\Controllers\Controller;
use App\Http\Requests\Medication\StoreMedicationRequest;
use App\Http\Requests\Medication\UpdateMedicationRequest;
use App\Models\Medication;
use App\Models\Nucleus;
use App\Services\MedicationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class MedicationController extends Controller
{
    public function __construct(
        private readonly MedicationService $medicationService,
    ) {}

    public function index(Request $request): View
    {
        /** @var Nucleus|null $nucleus */
        $nucleus = $request->attributes->get('current_nucleus');

        $medications = $nucleus
            ? $nucleus->medications()->orderBy('name')->get()
            : collect();

        $schedules = $nucleus
            ? $nucleus->schedules()->with('medications')->orderByDesc('is_active')->orderBy('id')->get()
            : collect();

        return view('inventory.index', [
            'nucleus' => $nucleus,
            'medications' => $medications,
            'schedules' => $schedules,
            'activeTab' => $request->query('tab', 'medicamentos'),
        ]);
    }

    public function create(Request $request): View|RedirectResponse
    {
        /** @var Nucleus|null $nucleus */
        $nucleus = $request->attributes->get('current_nucleus');
        if ($nucleus === null) {
            return redirect()->route('home')->with('info', 'Associe-se a um núcleo para adicionar medicamentos.');
        }

        Gate::authorize('manageMedications', $nucleus);

        return view('inventory.create', [
            'nucleus' => $nucleus,
        ]);
    }

    public function store(StoreMedicationRequest $request): RedirectResponse
    {
        $nucleus = $this->requireNucleus($request);
        Gate::authorize('manageMedications', $nucleus);

        $medication = $this->medicationService->create($nucleus, $request->validated());

        return redirect()
            ->route('inventory.index')
            ->with('status', "Medicamento {$medication->name} adicionado ao inventário.");
    }

    public function update(UpdateMedicationRequest $request, Medication $medication): RedirectResponse
    {
        $nucleus = $this->requireNucleus($request);

        if ($medication->nucleus_id !== $nucleus->id) {
            abort(403, 'Não tem permissão para alterar este medicamento.');
        }

        Gate::authorize('manageMedications', $nucleus);

        $this->medicationService->update($medication, $request->validated());

        return redirect()
            ->route('inventory.index')
            ->with('status', "Medicamento {$medication->name} atualizado com sucesso.");
    }

    public function destroy(Request $request, Medication $medication): RedirectResponse
    {
        $nucleus = $this->requireNucleus($request);

        if ($medication->nucleus_id !== $nucleus->id) {
            abort(403, 'Não tem permissão para remover este medicamento.');
        }

        Gate::authorize('manageMedications', $nucleus);

        $name = $medication->name;
        $this->medicationService->delete($medication);

        return redirect()
            ->route('inventory.index')
            ->with('status', "Medicamento {$name} removido do inventário.");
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
