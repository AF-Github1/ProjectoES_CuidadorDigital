<?php

namespace App\Http\Controllers\Medication;

use App\Http\Controllers\Controller;
use App\Http\Requests\Medication\StoreMedicationRequest;
use App\Http\Requests\Medication\UpdateMedicationRequest;
use App\Models\Medication;
use App\Models\Nucleus;
use App\Services\MedicationService;
use Illuminate\Http\JsonResponse;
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
            ? $nucleus->medications()
                ->with(['packages' => fn ($q) => $q
                    ->orderByRaw("CASE status WHEN 'open' THEN 0 WHEN 'sealed' THEN 1 WHEN 'empty' THEN 2 WHEN 'expired' THEN 3 ELSE 4 END")
                    ->orderByDesc('id')])
                ->orderBy('name')
                ->get()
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

    public function store(StoreMedicationRequest $request): RedirectResponse|JsonResponse
    {
        $nucleus = $this->requireNucleus($request);
        Gate::authorize('manageMedications', $nucleus);

        $medication = $this->medicationService->create($nucleus, $request->validated());
        $message = "Medicamento {$medication->name} adicionado ao inventário.";

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'medication' => [
                    'id' => $medication->id,
                    'name' => $medication->name,
                    'dosage_quantity' => $medication->dosage_quantity,
                    'unit_type' => $medication->unit_type,
                    'total_quantity' => $medication->total_quantity,
                    'min_quantity' => $medication->min_quantity,
                    'status' => $medication->status->value,
                ],
            ], 201);
        }

        return redirect()
            ->route('inventory.index')
            ->with('status', $message);
    }

    public function update(UpdateMedicationRequest $request, Medication $medication): RedirectResponse|JsonResponse
    {
        $nucleus = $this->requireNucleus($request);

        if ($medication->nucleus_id !== $nucleus->id) {
            abort(403, 'Não tem permissão para alterar este medicamento.');
        }

        Gate::authorize('manageMedications', $nucleus);

        $updated = $this->medicationService->update($medication, $request->validated());
        $message = "Medicamento {$updated->name} atualizado com sucesso.";

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'medication' => [
                    'id' => $updated->id,
                    'name' => $updated->name,
                    'dosage_quantity' => $updated->dosage_quantity,
                    'unit_type' => $updated->unit_type,
                    'total_quantity' => $updated->total_quantity,
                    'min_quantity' => $updated->min_quantity,
                    'status' => $updated->status->value,
                ],
            ]);
        }

        return redirect()
            ->route('inventory.index')
            ->with('status', $message);
    }

    public function destroy(Request $request, Medication $medication): RedirectResponse|JsonResponse
    {
        $nucleus = $this->requireNucleus($request);

        if ($medication->nucleus_id !== $nucleus->id) {
            abort(403, 'Não tem permissão para remover este medicamento.');
        }

        Gate::authorize('manageMedications', $nucleus);

        $id = $medication->id;
        $name = $medication->name;
        $this->medicationService->delete($medication);
        $message = "Medicamento {$name} removido do inventário.";

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'deleted_id' => $id,
            ]);
        }

        return redirect()
            ->route('inventory.index')
            ->with('status', $message);
    }
}
