<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\TechnicianRequest;
use App\Http\Resources\TechnicianResource;
use App\Models\Location;
use App\Models\Technician;
use App\Services\AdminActionLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

class TechnicianController extends Controller
{
    public function __construct(
        private AdminActionLogger $logger,
    ) {}

    public function index(): AnonymousResourceCollection
    {
        $technicians = Technician::with('baseLocation')
            ->orderBy('name')
            ->paginate(15);

        return TechnicianResource::collection($technicians);
    }

    public function show(Technician $technician): TechnicianResource
    {
        return new TechnicianResource($technician->load('baseLocation'));
    }

    public function store(TechnicianRequest $request): JsonResponse
    {
        $validated = $request->validated();
        [$lat, $lng] = $request->coordinates();

        $technician = DB::transaction(function () use ($validated, $lat, $lng): Technician {
            $tech = Technician::create([
                'name' => $validated['name'],
                'phone' => $validated['phone'],
                'status' => (int) $validated['status'],
            ]);

            Location::create([
                'name' => ! empty($validated['base_name']) ? $validated['base_name'] : "Base Técnica — {$tech->name}",
                'address' => $validated['base_address'],
                'postal_code' => $validated['base_postal_code'] ?? null,
                'type' => 'technician',
                'latitude' => $lat,
                'longitude' => $lng,
                'id_technician' => $tech->id_technician,
                'id_user' => null,
            ]);

            return $tech->load('baseLocation');
        });

        $this->logger->log(
            $request->user(),
            "API: Criou o técnico \"{$technician->name}\" (#{$technician->id_technician})."
        );

        return (new TechnicianResource($technician))
            ->response()
            ->setStatusCode(201);
    }

    public function update(TechnicianRequest $request, Technician $technician): TechnicianResource
    {
        $validated = $request->validated();
        [$lat, $lng] = $request->coordinates();

        DB::transaction(function () use ($technician, $validated, $lat, $lng): void {
            $technician->update([
                'name' => $validated['name'],
                'phone' => $validated['phone'],
                'status' => (int) $validated['status'],
            ]);

            $baseData = [
                'name' => ! empty($validated['base_name']) ? $validated['base_name'] : "Base Técnica — {$technician->name}",
                'address' => $validated['base_address'],
                'postal_code' => $validated['base_postal_code'] ?? null,
                'type' => 'technician',
                'latitude' => $lat,
                'longitude' => $lng,
                'id_technician' => $technician->id_technician,
                'id_user' => null,
            ];

            if ($technician->baseLocation) {
                $technician->baseLocation->update($baseData);
            } else {
                Location::create($baseData);
            }
        });

        $this->logger->log(
            $request->user(),
            "API: Atualizou o técnico \"{$technician->name}\" (#{$technician->id_technician})."
        );

        return new TechnicianResource($technician->fresh('baseLocation'));
    }

    public function destroy(Request $request, Technician $technician): JsonResponse
    {
        if ($technician->orders()->whereIn('order.status', ['pending', 'approved'])->exists()) {
            return response()->json([
                'message' => 'Não é possível eliminar o técnico porque tem pedidos em aberto.',
            ], 422);
        }

        if ($technician->baseLocation && $technician->baseLocation->equipment()->withTrashed()->exists()) {
            return response()->json([
                'message' => 'Não é possível eliminar o técnico porque a sua base tem equipamentos alocados.',
            ], 422);
        }

        $name = $technician->name;
        $id = $technician->id_technician;

        DB::transaction(function () use ($technician): void {
            $technician->baseLocation?->delete();
            $technician->delete();
        });

        $this->logger->log(
            $request->user(),
            "API: Eliminou o técnico \"{$name}\" (#{$id})."
        );

        return response()->json(['message' => 'Técnico eliminado com sucesso.']);
    }
}
