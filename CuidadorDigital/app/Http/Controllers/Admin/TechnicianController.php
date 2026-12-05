<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\TechnicianRequest;
use App\Models\Location;
use App\Models\Technician;
use App\Services\AdminActionLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class TechnicianController extends Controller
{
    public function __construct(
        private AdminActionLogger $logger,
    ) {}

    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));

        $technicians = Technician::query()
            ->with('baseLocation')
            ->withCount('orders')
            ->when($q !== '', fn ($query) => $query->where('name', 'like', '%'.$q.'%')->orWhere('phone', 'like', '%'.$q.'%'))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('admin.inventory.technicians.index', [
            'technicians' => $technicians,
            'q' => $q,
        ]);
    }

    public function create(): View
    {
        return view('admin.inventory.technicians.create', [
            'municipalities' => array_keys(config('rentals.municipalities', [])),
        ]);
    }

    public function store(TechnicianRequest $request): RedirectResponse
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

            return $tech;
        });

        $this->logger->log(
            $request->user('admin'),
            "Criou o técnico \"{$technician->name}\" (#{$technician->id_technician})."
        );

        return redirect()
            ->route('admin.technicians.index')
            ->with('success', "Técnico \"{$technician->name}\" criado com sucesso.");
    }

    public function show(Technician $technician): View
    {
        $technician->load([
            'baseLocation',
            'orders' => fn ($q) => $q->with(['client', 'rental'])->orderByDesc('id'),
        ]);

        return view('admin.inventory.technicians.show', [
            'technician' => $technician,
        ]);
    }

    public function edit(Technician $technician): View
    {
        $technician->load('baseLocation');

        return view('admin.inventory.technicians.edit', [
            'technician' => $technician,
            'municipalities' => array_keys(config('rentals.municipalities', [])),
        ]);
    }

    public function update(TechnicianRequest $request, Technician $technician): RedirectResponse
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
            $request->user('admin'),
            "Atualizou o técnico \"{$technician->name}\" (#{$technician->id_technician})."
        );

        return redirect()
            ->route('admin.technicians.index')
            ->with('success', "Técnico \"{$technician->name}\" atualizado com sucesso.");
    }

    public function destroy(Request $request, Technician $technician): RedirectResponse
    {
        $hasOpenOrders = $technician->orders()
            ->whereIn('order.status', ['pending', 'approved'])
            ->exists();

        if ($hasOpenOrders) {
            return redirect()
                ->route('admin.technicians.index')
                ->with('error', "Não é possível eliminar o técnico \"{$technician->name}\" porque tem pedidos em aberto.");
        }

        if ($technician->baseLocation && $technician->baseLocation->equipment()->withTrashed()->exists()) {
            return redirect()
                ->route('admin.technicians.index')
                ->with('error', "Não é possível eliminar o técnico \"{$technician->name}\" porque a sua base tem equipamentos associados.");
        }

        $name = $technician->name;
        $id = $technician->id_technician;

        DB::transaction(function () use ($technician): void {
            $technician->baseLocation?->delete();
            $technician->delete();
        });

        $this->logger->log(
            $request->user('admin'),
            "Eliminou o técnico \"{$name}\" (#{$id})."
        );

        return redirect()
            ->route('admin.technicians.index')
            ->with('success', "Técnico \"{$name}\" eliminado com sucesso.");
    }
}
