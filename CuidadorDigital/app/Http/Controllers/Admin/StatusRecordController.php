<?php

namespace App\Http\Controllers\Admin;

use App\Enums\RentalStatus;
use App\Http\Controllers\Controller;
use App\Models\Equipment;
use App\Models\RentalRecord;
use App\Models\StatusRecord;
use App\Services\AdminActionLogger;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class StatusRecordController extends Controller
{
    public function __construct(
        private AdminActionLogger $logger,
    ) {}

    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));

        $records = StatusRecord::query()
            ->with('equipment.specification')
            ->when($q !== '', function ($query) use ($q): void {
                $like = '%'.$q.'%';
                $query->where(function ($sub) use ($q, $like): void {
                    $sub->where('status', 'like', $like)
                        ->orWhere('reason', 'like', $like);
                    if (ctype_digit($q)) {
                        $sub->orWhere('pin', (int) $q);
                    }
                });
            })
            ->orderByDesc('start_date')
            ->orderByDesc('id_status_record')
            ->paginate(15)
            ->withQueryString();

        return view('admin.inventory.status-records.index', [
            'records' => $records,
            'q' => $q,
        ]);
    }

    public function create(): View
    {
        return view('admin.inventory.status-records.create', [
            'equipmentList' => Equipment::with('specification')->orderBy('pin')->get(),
            'statuses' => StatusRecord::STATUSES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $record = StatusRecord::create($this->validateStatusRecord($request));

        $this->logger->log(
            $request->user('admin'),
            "Registou indisponibilidade ({$record->status}) para o equipamento PIN {$record->pin}."
        );

        $redirect = redirect()
            ->route('admin.status-records.index')
            ->with('success', "Indisponibilidade registada para o equipamento PIN #{$record->pin}.");

        $affected = $this->overlappingReservedRentals($record);
        if ($affected !== []) {
            $ids = implode(', ', array_map(fn (int $id): string => "#{$id}", $affected));
            $redirect->with('warning', "Atenção: esta indisponibilidade sobrepõe-se a alugueres reservados/ativos ({$ids}).");
        }

        return $redirect;
    }

    public function show(StatusRecord $statusRecord): View
    {
        $statusRecord->load('equipment.specification');

        return view('admin.inventory.status-records.show', [
            'record' => $statusRecord,
        ]);
    }

    public function edit(StatusRecord $statusRecord): View
    {
        $equipmentList = Equipment::withTrashed()
            ->where(function ($query) use ($statusRecord): void {
                $query->whereNull('deleted_at')
                    ->orWhere('pin', $statusRecord->pin);
            })
            ->with('specification')
            ->orderBy('pin')
            ->get();

        return view('admin.inventory.status-records.edit', [
            'record' => $statusRecord,
            'equipmentList' => $equipmentList,
            'statuses' => StatusRecord::STATUSES,
        ]);
    }

    public function update(Request $request, StatusRecord $statusRecord): RedirectResponse
    {
        $statusRecord->update($this->validateStatusRecord($request, $statusRecord));

        $this->logger->log(
            $request->user('admin'),
            "Atualizou indisponibilidade #{$statusRecord->id_status_record} do equipamento PIN {$statusRecord->pin}."
        );

        $redirect = redirect()
            ->route('admin.status-records.index')
            ->with('success', "Indisponibilidade #{$statusRecord->id_status_record} atualizada com sucesso.");

        $affected = $this->overlappingReservedRentals($statusRecord);
        if ($affected !== []) {
            $ids = implode(', ', array_map(fn (int $id): string => "#{$id}", $affected));
            $redirect->with('warning', "Atenção: esta indisponibilidade sobrepõe-se a alugueres reservados/ativos ({$ids}).");
        }

        return $redirect;
    }

    public function destroy(Request $request, StatusRecord $statusRecord): RedirectResponse
    {
        $id = $statusRecord->id_status_record;
        $pin = $statusRecord->pin;
        $statusRecord->delete();

        $this->logger->log(
            $request->user('admin'),
            "Eliminou indisponibilidade #{$id} do equipamento PIN {$pin}."
        );

        return redirect()
            ->route('admin.status-records.index')
            ->with('success', "Registo de indisponibilidade #{$id} eliminado.");
    }

    private function validateStatusRecord(Request $request, ?StatusRecord $existing = null): array
    {
        $pinRule = Rule::exists('equipment', 'pin');
        if ($existing === null || (int) $request->input('pin') !== (int) $existing->pin) {
            $pinRule->whereNull('deleted_at');
        }

        return $request->validate([
            'pin' => ['required', 'integer', $pinRule],
            'status' => ['required', 'string', Rule::in(array_keys(StatusRecord::STATUSES))],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ], [
            'pin.required' => 'Selecione o equipamento.',
            'pin.exists' => 'O equipamento selecionado não existe.',
            'status.in' => 'O tipo de indisponibilidade selecionado não é válido.',
            'start_date.required' => 'Indique a data de início.',
            'end_date.after_or_equal' => 'A data de fim deve ser igual ou posterior à data de início.',
        ]);
    }

    private function overlappingReservedRentals(StatusRecord $record): array
    {
        $from = $record->start_date->copy()->startOfDay()->toDateString();
        $until = $record->end_date
            ? $record->end_date->copy()->startOfDay()->toDateString()
            : Carbon::create(2099, 12, 31)->toDateString();

        return RentalRecord::query()
            ->whereIn('order_status', RentalStatus::blockingValues())
            ->whereDate('rental_date', '<=', $until)
            ->whereDate('max_return_date', '>=', $from)
            ->whereHas('equipment', fn ($q) => $q->where('equipment.pin', $record->pin))
            ->orderBy('id_record')
            ->pluck('id_record')
            ->map(fn ($id): int => (int) $id)
            ->all();
    }
}
