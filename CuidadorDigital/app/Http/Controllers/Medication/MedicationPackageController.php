<?php

namespace App\Http\Controllers\Medication;

use App\Enums\MedicationPackageStatus;
use App\Http\Controllers\Controller;
use App\Models\Medication;
use App\Models\MedicationPackage;
use App\Models\Nucleus;
use App\Services\MedicationPackageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class MedicationPackageController extends Controller
{
    public function __construct(
        private readonly MedicationPackageService $packageService,
    ) {}

    public function store(Request $request, Medication $medication): RedirectResponse|JsonResponse
    {
        $nucleus = $this->requireAuthorizedMedication($request, $medication);

        $validated = $request->validate([
            'package_type' => ['required', 'string', 'max:45'],
            'package_count' => ['nullable', 'integer', 'min:1', 'max:50'],
            'initial_quantity' => ['required', 'numeric', 'gt:0', 'max:99999'],
            'expiry_date' => ['nullable', 'date'],
            'label' => ['nullable', 'string', 'max:80'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $created = $this->packageService->addPackages($medication, $validated);
        $count = $created->count();
        $message = $count === 1
            ? "Nova embalagem adicionada a {$medication->name}."
            : "{$count} novas embalagens adicionadas a {$medication->name}.";

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'created_count' => $count,
                'medication_total_quantity' => $medication->fresh()->total_quantity,
            ], 201);
        }

        return redirect()
            ->route('inventory.index')
            ->with('status', $message);
    }

    public function update(Request $request, Medication $medication, MedicationPackage $package): RedirectResponse|JsonResponse
    {
        $this->requireAuthorizedMedication($request, $medication);

        if ($package->medication_id !== $medication->id) {
            abort(403, 'Esta embalagem não pertence ao medicamento selecionado.');
        }

        $validated = $request->validate([
            'label' => ['sometimes', 'nullable', 'string', 'max:80'],
            'package_type' => ['sometimes', 'required', 'string', 'max:45'],
            'initial_quantity' => ['sometimes', 'required', 'numeric', 'min:0', 'max:99999'],
            'remaining_quantity' => ['sometimes', 'required', 'numeric', 'min:0', 'max:99999'],
            'status' => ['sometimes', 'required', Rule::enum(MedicationPackageStatus::class)],
            'expiry_date' => ['sometimes', 'nullable', 'date'],
            'opened_at' => ['sometimes', 'nullable', 'date', 'before_or_equal:today'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:255'],
        ]);

        $updated = $this->packageService->forceUpdatePackage($package, $validated);
        $message = "Instância {$updated->displayLabel()} atualizada com sucesso.";

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'package' => [
                    'id' => $updated->id,
                    'label' => $updated->displayLabel(),
                    'status' => $updated->status->value,
                    'remaining_quantity' => $updated->remaining_quantity,
                    'opened_at' => $updated->opened_at?->toDateString(),
                ],
                'medication_total_quantity' => $medication->fresh()->total_quantity,
            ]);
        }

        return redirect()
            ->route('inventory.index')
            ->with('status', $message);
    }

    public function destroy(Request $request, Medication $medication, MedicationPackage $package): RedirectResponse|JsonResponse
    {
        $this->requireAuthorizedMedication($request, $medication);

        if ($package->medication_id !== $medication->id) {
            abort(403, 'Esta embalagem não pertence ao medicamento selecionado.');
        }

        $label = $package->displayLabel();
        $id = $package->id;
        $this->packageService->deletePackage($package);
        $message = "Instância {$label} removida de {$medication->name}.";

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

    private function requireAuthorizedMedication(Request $request, Medication $medication): Nucleus
    {
        $nucleus = $this->requireNucleus($request);

        if ($medication->nucleus_id !== $nucleus->id) {
            abort(403, 'Não tem permissão para alterar este medicamento.');
        }

        Gate::authorize('manageMedications', $nucleus);

        return $nucleus;
    }
}
