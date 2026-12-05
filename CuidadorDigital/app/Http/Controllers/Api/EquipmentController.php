<?php

namespace App\Http\Controllers\Api;

use App\Builders\EquipmentSearchBuilder;
use App\Commands\CommandInvoker;
use App\Commands\PurgeEquipmentCommand;
use App\Enums\RentalStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\CatalogFilterRequest;
use App\Http\Resources\EquipmentResource;
use App\Models\Equipment;
use App\Services\AdminActionLogger;
use App\Services\AvailabilityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class EquipmentController extends Controller
{
    public function __construct(
        private AdminActionLogger $logger,
        private CommandInvoker $invoker,
    ) {}

    public function index(CatalogFilterRequest $request, AvailabilityService $availability): AnonymousResourceCollection
    {
        $validated = $request->validated();

        $equipment = EquipmentSearchBuilder::new($availability)
            ->search($validated['q'] ?? null)
            ->inCategory(isset($validated['category']) ? (int) $validated['category'] : null)
            ->atLocation(isset($validated['location']) ? (int) $validated['location'] : null)
            ->availableBetween($validated['from'] ?? null, $validated['until'] ?? null)
            ->sortBy($validated['sort'] ?? null)
            ->paginate(15)
            ->withQueryString();

        return EquipmentResource::collection($equipment);
    }

    public function show(Equipment $equipment): EquipmentResource
    {
        return new EquipmentResource($equipment->load(['specification', 'category', 'location']));
    }

    public function store(Request $request): JsonResponse
    {
        $equipment = Equipment::create($this->validateEquipment($request, true));
        $equipment->load(['specification', 'category', 'location']);

        $this->logger->log(
            $request->user(),
            "API: Criou o equipamento PIN {$equipment->pin}."
        );

        return (new EquipmentResource($equipment))
            ->response()
            ->setStatusCode(201);
    }

    public function update(Request $request, Equipment $equipment): EquipmentResource
    {
        $equipment->update($this->validateEquipment($request, false));
        $equipment->load(['specification', 'category', 'location']);

        $this->logger->log(
            $request->user(),
            "API: Atualizou o equipamento PIN {$equipment->pin}."
        );

        return new EquipmentResource($equipment);
    }

    public function destroy(Request $request, Equipment $equipment): JsonResponse
    {
        $hasNonTerminal = $equipment->rentals()
            ->whereIn('rental_record.order_status', [
                RentalStatus::PendingPayment->value,
                RentalStatus::Reserved->value,
                RentalStatus::Active->value,
            ])
            ->exists();

        if ($hasNonTerminal) {
            return response()->json([
                'message' => 'Não é possível eliminar o equipamento porque possui alugueres ativos, reservados ou pendentes.',
            ], 422);
        }

        $pin = $equipment->pin;
        $equipment->delete();

        $this->logger->log(
            $request->user(),
            "API: Descartou o equipamento PIN {$pin} (histórico preservado)."
        );

        return response()->json([
            'message' => 'Equipamento descartado com sucesso. O histórico foi preservado.',
        ]);
    }

    public function purge(Request $request, Equipment $equipment): JsonResponse
    {
        $pin = $this->invoker->run(
            new PurgeEquipmentCommand($equipment),
            $request->user()
        );

        return response()->json([
            'message' => "Equipamento PIN #{$pin} e todas as suas associações foram purgados permanentemente.",
        ]);
    }

    private function validateEquipment(Request $request, bool $isCreate): array
    {
        $rules = [
            'cat_code' => ['required', 'integer', 'exists:specification,cat_code'],
            'id_category' => ['required', 'integer', 'exists:category,id_category'],
            'id_location' => [
                'required',
                'integer',
                Rule::exists('location', 'id_location')->where('type', 'warehouse'),
            ],
            'acquired_date' => ['required', 'date'],
            'description' => ['nullable', 'string', 'max:1000'],
        ];

        if ($isCreate) {
            $rules['pin'] = ['required', 'integer', 'min:1', 'unique:equipment,pin'];
        }

        return $request->validate($rules);
    }
}
