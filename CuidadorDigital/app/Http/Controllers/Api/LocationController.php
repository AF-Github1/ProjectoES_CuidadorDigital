<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\LocationResource;
use App\Models\Admin;
use App\Models\Client;
use App\Models\Location;
use App\Services\AdminActionLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;

class LocationController extends Controller
{
    public function __construct(
        private AdminActionLogger $logger,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $isAdmin = $request->user('sanctum') instanceof Admin;

        $locations = Location::query()
            ->when(! $isAdmin, fn ($q) => $q->warehouses())
            ->when($isAdmin && filled($request->query('type')), fn ($q) => $q->where('type', (string) $request->query('type')))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return LocationResource::collection($locations);
    }

    public function show(Request $request, Location $location)
    {
        $user = $request->user('sanctum');

        // Obras privadas só podem ser consultadas por administradores ou pelo próprio cliente
        if ($location->type === 'worksite') {
            $isOwner = $user instanceof Client && $location->id_user === $user->id_user;

            if (! ($user instanceof Admin) && ! $isOwner) {
                abort(403, 'Não tem permissão para consultar esta obra.');
            }
        }

        // Bases técnicas contêm dados privados dos técnicos e são restritas a administradores
        if ($location->type === 'technician' && ! ($user instanceof Admin)) {
            abort(403, 'Não tem permissão para consultar esta base técnica.');
        }

        if ($user instanceof Admin) {
            $location->load('technician');
        }

        return new LocationResource($location);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validateLocation($request);
        if ($data['type'] !== 'technician') {
            $data['id_technician'] = null;
        }
        $data['id_user'] = null;

        $location = Location::create($data);
        Cache::forget('footer.warehouses');

        $this->logger->log(
            $request->user(),
            "API: Criou o local \"{$location->name}\" (#{$location->id_location})."
        );

        return (new LocationResource($location))
            ->response()
            ->setStatusCode(201);
    }

    public function update(Request $request, Location $location): LocationResource|JsonResponse
    {
        if ($location->type === 'worksite') {
            return response()->json(['message' => 'Obras de clientes não podem ser editadas por este endpoint.'], 422);
        }

        $data = $this->validateLocation($request, $location);
        if ($data['type'] !== 'technician') {
            $data['id_technician'] = null;
        }

        if ($location->type === 'warehouse' && $data['type'] !== 'warehouse' && $location->equipment()->withTrashed()->exists()) {
            return response()->json([
                'message' => 'Não é possível alterar o tipo deste armazém enquanto tiver equipamentos alocados.',
            ], 422);
        }

        $location->update($data);
        Cache::forget('footer.warehouses');

        $this->logger->log(
            $request->user(),
            "API: Atualizou o local \"{$location->name}\" (#{$location->id_location})."
        );

        return new LocationResource($location);
    }

    public function destroy(Request $request, Location $location): JsonResponse
    {
        if ($location->type === 'worksite') {
            return response()->json(['message' => 'Obras de clientes não podem ser eliminadas por este endpoint.'], 422);
        }

        if ($location->type === 'technician' && $location->id_technician !== null && $location->technician()->exists()) {
            return response()->json([
                'message' => 'Não é possível eliminar a base técnica enquanto estiver associada a um técnico.',
            ], 422);
        }

        if ($location->equipment()->withTrashed()->exists()) {
            return response()->json([
                'message' => 'Não é possível eliminar o local porque existem equipamentos alocados.',
            ], 422);
        }

        $id = $location->id_location;
        $name = $location->name ?? $location->address;
        $location->delete();
        Cache::forget('footer.warehouses');

        $this->logger->log(
            $request->user(),
            "API: Eliminou o local \"{$name}\" (#{$id})."
        );

        return response()->json(['message' => 'Local eliminado com sucesso.']);
    }

    private function validateLocation(Request $request, ?Location $location = null): array
    {
        $isTech = $request->input('type') === 'technician';

        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'address' => ['required', 'string', 'max:255'],
            'postal_code' => ['nullable', 'string', 'max:20'],
            'type' => ['required', 'string', Rule::in(['warehouse', 'technician'])],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'id_technician' => [
                $isTech ? 'required' : 'nullable',
                'integer',
                'exists:technician,id_technician',
                $isTech
                    ? Rule::unique('location', 'id_technician')->ignore($location?->id_location, 'id_location')
                    : 'nullable',
            ],
        ]);
    }
}
