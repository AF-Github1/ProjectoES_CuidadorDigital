<?php

namespace App\Http\Controllers\Admin;

use App\Commands\CommandInvoker;
use App\Commands\PurgeEquipmentCommand;
use App\Enums\RentalStatus;
use App\Exceptions\InvalidRentalTransition;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Equipment;
use App\Models\Location;
use App\Models\Specification;
use App\Services\AdminActionLogger;
use App\Services\AvailabilityService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EquipmentController extends Controller
{
    public function __construct(
        private AdminActionLogger $logger,
        private CommandInvoker $invoker,
    ) {}

    public function index(Request $request, AvailabilityService $availability): View
    {
        $q = trim((string) $request->query('q', ''));
        $show = $request->query('show') === 'discarded' ? 'discarded' : 'active';

        $equipment = ($show === 'discarded' ? Equipment::onlyTrashed() : Equipment::query())
            ->with(['specification', 'category', 'location'])
            ->when($q !== '', function ($query) use ($q): void {
                $like = '%'.$q.'%';
                $query->where(function ($sub) use ($q, $like): void {
                    $sub->where('description', 'like', $like)
                        ->orWhereHas('specification', fn ($s) => $s->where('name', 'like', $like)->orWhere('brand', 'like', $like));
                    if (ctype_digit($q)) {
                        $sub->orWhere('pin', (int) $q);
                    }
                });
            })
            ->orderBy('pin')
            ->paginate(15)
            ->withQueryString();

        $statuses = [];
        foreach ($equipment as $unit) {
            $statuses[$unit->pin] = $unit->trashed()
                ? 'discarded'
                : $availability->currentStatus($unit);
        }

        return view('admin.inventory.equipment.index', [
            'equipment' => $equipment,
            'statuses' => $statuses,
            'q' => $q,
            'show' => $show,
            'discardedCount' => Equipment::onlyTrashed()->count(),
        ]);
    }

    public function create(): View
    {
        return view('admin.inventory.equipment.create', [
            'specifications' => Specification::orderBy('name')->get(),
            'categories' => Category::orderBy('name')->get(),
            'warehouses' => Location::warehouses()->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateEquipment($request, true);
        $equipment = Equipment::create($validated);

        $this->logger->log(
            $request->user('admin'),
            "Criou o equipamento PIN {$equipment->pin}."
        );

        return redirect()
            ->route('admin.equipment.index')
            ->with('success', "Equipamento PIN #{$equipment->pin} criado com sucesso.");
    }

    public function show(Equipment $equipment, AvailabilityService $availability): View
    {
        $equipment->load(['specification', 'category', 'location']);

        $rentalHistory = $equipment->rentals()
            ->with('client')
            ->orderByDesc('rental_date')
            ->orderByDesc('id_record')
            ->get();

        $statusHistory = $equipment->statusRecords()
            ->orderByDesc('start_date')
            ->orderByDesc('id_status_record')
            ->get();

        return view('admin.inventory.equipment.show', [
            'equipment' => $equipment,
            'currentStatus' => $equipment->trashed() ? 'discarded' : $availability->currentStatus($equipment),
            'rentalHistory' => $rentalHistory,
            'statusHistory' => $statusHistory,
        ]);
    }

    public function edit(Equipment $equipment): View
    {
        return view('admin.inventory.equipment.edit', [
            'equipment' => $equipment,
            'specifications' => Specification::orderBy('name')->get(),
            'categories' => Category::orderBy('name')->get(),
            'warehouses' => Location::warehouses()->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Equipment $equipment): RedirectResponse
    {
        $equipment->update($this->validateEquipment($request, false));

        $this->logger->log(
            $request->user('admin'),
            "Atualizou o equipamento PIN {$equipment->pin}."
        );

        return redirect()
            ->route('admin.equipment.index')
            ->with('success', "Equipamento PIN #{$equipment->pin} atualizado com sucesso.");
    }

    public function destroy(Request $request, Equipment $equipment): RedirectResponse
    {
        $hasNonTerminal = $equipment->rentals()
            ->whereIn('rental_record.order_status', [
                RentalStatus::PendingPayment->value,
                RentalStatus::Reserved->value,
                RentalStatus::Active->value,
            ])
            ->exists();

        if ($hasNonTerminal) {
            return redirect()
                ->route('admin.equipment.index')
                ->with('error', "Não é possível descartar o equipamento PIN #{$equipment->pin} porque possui alugueres ativos, reservados ou pendentes.");
        }

        $pin = $equipment->pin;
        $equipment->delete();

        $this->logger->log(
            $request->user('admin'),
            "Descartou o equipamento PIN {$pin} (histórico preservado)."
        );

        return redirect()
            ->route('admin.equipment.index')
            ->with('success', "Equipamento PIN #{$pin} descartado. O histórico de utilização e manutenção foi preservado.");
    }

    public function restore(Request $request, Equipment $equipment): RedirectResponse
    {
        if ($equipment->trashed()) {
            $equipment->restore();

            $this->logger->log(
                $request->user('admin'),
                "Restaurou o equipamento PIN {$equipment->pin}."
            );
        }

        return redirect()
            ->route('admin.equipment.show', $equipment)
            ->with('success', "Equipamento PIN #{$equipment->pin} restaurado e novamente ativo no catálogo.");
    }

    public function purge(Request $request, Equipment $equipment): RedirectResponse
    {
        try {
            $pin = $this->invoker->run(
                new PurgeEquipmentCommand($equipment),
                $request->user('admin')
            );
        } catch (InvalidRentalTransition $e) {
            return redirect()
                ->route('admin.equipment.index', ['show' => $equipment->trashed() ? 'discarded' : 'active'])
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('admin.equipment.index', ['show' => 'discarded'])
            ->with('success', "Equipamento PIN #{$pin} e todas as suas associações foram purgados permanentemente.");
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

        return $request->validate($rules, [
            'pin.required' => 'Indique o número PIN único do equipamento.',
            'pin.unique' => 'Já existe um equipamento registado com este PIN.',
            'cat_code.exists' => 'A especificação selecionada não existe.',
            'id_category.exists' => 'A categoria selecionada não existe.',
            'id_location.exists' => 'O local selecionado deve ser um armazém válido.',
            'acquired_date.required' => 'Indique a data de aquisição.',
        ]);
    }
}
