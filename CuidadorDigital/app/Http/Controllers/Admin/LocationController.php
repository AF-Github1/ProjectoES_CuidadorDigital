<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Location;
use App\Models\Technician;
use App\Services\AdminActionLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LocationController extends Controller
{
    public function __construct(
        private AdminActionLogger $logger,
    ) {}

    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $type = $request->query('type');

        $locations = Location::query()
            ->with(['technician', 'owner'])
            ->withCount('equipment')
            ->when($q !== '', function ($query) use ($q): void {
                $like = '%'.$q.'%';
                $query->where(fn ($sub) => $sub->where('name', 'like', $like)->orWhere('address', 'like', $like));
            })
            ->when(in_array($type, ['warehouse', 'technician', 'worksite'], true), fn ($query) => $query->where('type', $type))
            ->orderBy('type')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('admin.inventory.locations.index', [
            'locations' => $locations,
            'q' => $q,
            'type' => $type,
        ]);
    }

    public function create(): View
    {
        return view('admin.inventory.locations.create', [
            'technicians' => Technician::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateLocation($request);
        if ($data['type'] !== 'technician') {
            $data['id_technician'] = null;
        }
        $data['id_user'] = null;

        $location = Location::create($data);
        Cache::forget('footer.warehouses');

        $this->logger->log(
            $request->user('admin'),
            "Criou o local \"{$location->name}\" ({$location->type}, #{$location->id_location})."
        );

        return redirect()
            ->route('admin.locations.index')
            ->with('success', "Local \"{$location->name}\" criado com sucesso.");
    }

    public function show(Location $location): View
    {
        $location->load(['technician', 'owner', 'equipment.specification']);

        return view('admin.inventory.locations.show', [
            'location' => $location,
        ]);
    }

    public function edit(Location $location): View|RedirectResponse
    {
        if ($location->type === 'worksite') {
            return redirect()
                ->route('admin.locations.index')
                ->with('error', 'As obras pertencem aos clientes e são apenas de consulta nesta área.');
        }

        return view('admin.inventory.locations.edit', [
            'location' => $location,
            'technicians' => Technician::orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Location $location): RedirectResponse
    {
        if ($location->type === 'worksite') {
            return redirect()
                ->route('admin.locations.index')
                ->with('error', 'As obras pertencem aos clientes e não podem ser editadas aqui.');
        }

        $data = $this->validateLocation($request, $location);
        if ($data['type'] !== 'technician') {
            $data['id_technician'] = null;
        }

        if ($location->type === 'warehouse' && $data['type'] !== 'warehouse' && $location->equipment()->withTrashed()->exists()) {
            return redirect()
                ->route('admin.locations.edit', $location)
                ->withInput()
                ->with('error', 'Não é possível alterar o tipo deste armazém enquanto tiver equipamentos alocados.');
        }

        $location->update($data);
        Cache::forget('footer.warehouses');

        $this->logger->log(
            $request->user('admin'),
            "Atualizou o local \"{$location->name}\" (#{$location->id_location})."
        );

        return redirect()
            ->route('admin.locations.index')
            ->with('success', "Local \"{$location->name}\" atualizado com sucesso.");
    }

    public function destroy(Request $request, Location $location): RedirectResponse
    {
        if ($location->type === 'worksite') {
            return redirect()
                ->route('admin.locations.index')
                ->with('error', 'As obras pertencem aos clientes e não podem ser eliminadas aqui.');
        }

        if ($location->type === 'technician' && $location->id_technician !== null && $location->technician()->exists()) {
            return redirect()
                ->route('admin.locations.index')
                ->with('error', "Não é possível eliminar a base técnica \"{$location->name}\" enquanto estiver associada a um técnico.");
        }

        if ($location->equipment()->withTrashed()->exists()) {
            return redirect()
                ->route('admin.locations.index')
                ->with('error', "Não é possível eliminar o local \"{$location->name}\" porque existem equipamentos alocados neste local.");
        }

        $name = $location->name ?? $location->address;
        $id = $location->id_location;
        $location->delete();
        Cache::forget('footer.warehouses');

        $this->logger->log(
            $request->user('admin'),
            "Eliminou o local \"{$name}\" (#{$id})."
        );

        return redirect()
            ->route('admin.locations.index')
            ->with('success', "Local \"{$name}\" eliminado com sucesso.");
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
        ], [
            'name.required' => 'Indique o nome do local.',
            'address.required' => 'Indique a morada.',
            'type.in' => 'O tipo deve ser armazém ou base de técnico.',
            'id_technician.required' => 'Selecione o técnico associado a esta base.',
            'id_technician.unique' => 'Este técnico já tem uma base técnica associada.',
        ]);
    }
}
