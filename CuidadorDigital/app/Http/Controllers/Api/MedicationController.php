<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Medication\StoreMedicationRequest;
use App\Http\Requests\Medication\UpdateMedicationRequest;
use App\Http\Resources\MedicationResource;
use App\Models\Medication;
use App\Models\Nucleus;
use App\Services\MedicationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class MedicationController extends Controller
{
    public function __construct(
        private readonly MedicationService $medicationService,
    ) {}

    public function index(Nucleus $nucleus): AnonymousResourceCollection
    {
        Gate::authorize('view', $nucleus);

        return MedicationResource::collection($nucleus->medications()->orderBy('name')->get());
    }

    public function store(StoreMedicationRequest $request, Nucleus $nucleus): JsonResponse
    {
        Gate::authorize('manageMedications', $nucleus);

        $medication = $this->medicationService->create($nucleus, $request->validated());

        return (new MedicationResource($medication))
            ->response()
            ->setStatusCode(201);
    }

    public function update(UpdateMedicationRequest $request, Nucleus $nucleus, Medication $medication): MedicationResource
    {
        Gate::authorize('manageMedications', $nucleus);

        if ($medication->nucleus_id !== $nucleus->id) {
            abort(404);
        }

        $updated = $this->medicationService->update($medication, $request->validated());

        return new MedicationResource($updated);
    }

    public function destroy(Nucleus $nucleus, Medication $medication): Response
    {
        Gate::authorize('manageMedications', $nucleus);

        if ($medication->nucleus_id !== $nucleus->id) {
            abort(404);
        }

        $this->medicationService->delete($medication);

        return response()->noContent();
    }
}
