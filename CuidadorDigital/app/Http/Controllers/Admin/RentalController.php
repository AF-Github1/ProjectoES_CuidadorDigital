<?php

namespace App\Http\Controllers\Admin;

use App\Enums\RentalStatus;
use App\Exceptions\InvalidRentalTransition;
use App\Facades\Rentals;
use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\RentalRecord;
use App\Services\PricingCalculator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RentalController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status');
        $clientId = $request->query('client');
        $from = $request->query('from');
        $until = $request->query('until');
        $overdue = $request->boolean('overdue');
        $pin = $request->query('pin');

        $query = RentalRecord::query()
            ->with(['client', 'equipment.specification', 'destination'])
            ->orderByDesc('id_record');

        if (filled($status) && RentalStatus::tryFrom((string) $status) !== null) {
            $query->where('order_status', (string) $status);
        }

        if (filled($clientId) && ctype_digit((string) $clientId)) {
            $query->where('id_user', (int) $clientId);
        }

        if (filled($from)) {
            $query->whereDate('rental_date', '>=', (string) $from);
        }

        if (filled($until)) {
            $query->whereDate('rental_date', '<=', (string) $until);
        }

        if ($overdue) {
            $query->where('order_status', RentalStatus::Active->value)
                ->whereDate('max_return_date', '<', today()->toDateString());
        }

        if (filled($pin) && ctype_digit((string) $pin)) {
            $query->whereHas('equipment', fn ($q) => $q->where('equipment.pin', (int) $pin));
        }

        $rentals = $query->paginate(15)->withQueryString();
        $clients = Client::orderBy('name')->get(['id_user', 'name']);

        return view('admin.rentals.index', [
            'rentals' => $rentals,
            'clients' => $clients,
            'statuses' => RentalStatus::cases(),
            'filters' => [
                'status' => $status,
                'client' => $clientId,
                'from' => $from,
                'until' => $until,
                'overdue' => $overdue,
                'pin' => $pin,
            ],
        ]);
    }

    public function show(RentalRecord $rental, PricingCalculator $pricing): View
    {
        $rental->load([
            'client',
            'equipment.specification',
            'equipment.category',
            'equipment.location',
            'destination',
            'payments',
            'claimedBy',
            'orders.technicians',
            'orders.leadTechnician',
        ]);

        $quoteBreakdown = null;
        if ($rental->equipment->isNotEmpty() && $rental->rental_date && $rental->max_return_date) {
            $quoteBreakdown = $pricing->quote(
                $rental->equipment,
                $rental->rental_date,
                $rental->max_return_date,
                $rental->destination
            );
        }

        return view('admin.rentals.show', [
            'rental' => $rental,
            'quoteBreakdown' => $quoteBreakdown,
        ]);
    }

    public function deliver(Request $request, RentalRecord $rental): RedirectResponse
    {
        try {
            Rentals::deliver($rental, $request->user('admin'));
        } catch (InvalidRentalTransition $e) {
            return redirect()
                ->route('admin.rentals.show', $rental)
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('admin.rentals.show', $rental)
            ->with('success', 'Entrega registada. O aluguer encontra-se agora ativo.');
    }

    public function return(Request $request, RentalRecord $rental): RedirectResponse
    {
        $admin = $request->user('admin');

        if ($rental->isClaimedByOther($admin) && ! $admin->isFull()) {
            return redirect()
                ->route('admin.rentals.show', $rental)
                ->with('error', 'Este aluguer em atraso está a ser tratado por outro administrador.');
        }

        $validated = $request->validate([
            'return_date' => ['nullable', 'date', 'after_or_equal:'.$rental->rental_date->toDateString()],
        ], [
            'return_date.after_or_equal' => 'A data de devolução não pode ser anterior à data de início do aluguer.',
        ]);

        $date = ! empty($validated['return_date']) ? (string) $validated['return_date'] : today();

        try {
            Rentals::return($rental, $date, $admin);
        } catch (InvalidRentalTransition $e) {
            return redirect()
                ->route('admin.rentals.show', $rental)
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('admin.rentals.show', $rental)
            ->with('success', 'Devolução registada com sucesso.');
    }

    public function cancel(Request $request, RentalRecord $rental): RedirectResponse
    {
        try {
            Rentals::cancel($rental, $request->user('admin'));
        } catch (InvalidRentalTransition $e) {
            return redirect()
                ->route('admin.rentals.show', $rental)
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('admin.rentals.show', $rental)
            ->with('success', 'Aluguer cancelado e ação registada no histórico.');
    }

    public function edit(RentalRecord $rental): View
    {
        $rental->load(['client', 'equipment.specification']);

        return view('admin.rentals.edit', [
            'rental' => $rental,
            'statuses' => RentalStatus::cases(),
        ]);
    }

    public function update(Request $request, RentalRecord $rental): RedirectResponse
    {
        $statuses = array_map(fn (RentalStatus $s) => $s->value, RentalStatus::cases());

        $validated = $request->validate([
            'rental_date' => ['required', 'date'],
            'max_return_date' => ['required', 'date', 'after_or_equal:rental_date'],
            'return_date' => ['nullable', 'date'],
            'price' => ['required', 'numeric', 'min:0'],
            'order_status' => ['required', 'string', Rule::in($statuses)],
            'description' => ['nullable', 'string', 'max:1000'],
            'reason' => ['required', 'string', 'min:3', 'max:500'],
        ], [
            'reason.required' => 'É obrigatório indicar o motivo da alteração forçada.',
            'reason.min' => 'O motivo deve ter pelo menos 3 caracteres.',
            'max_return_date.after_or_equal' => 'A data prevista de devolução deve ser igual ou posterior à data de início.',
        ], [
            'rental_date' => 'data de início',
            'max_return_date' => 'data prevista de devolução',
            'return_date' => 'data efetiva de devolução',
            'price' => 'preço',
            'order_status' => 'estado',
            'description' => 'descrição',
            'reason' => 'motivo',
        ]);

        $reason = (string) $validated['reason'];
        unset($validated['reason']);

        Rentals::forceUpdate($rental, $validated, $reason, $request->user('admin'));

        return redirect()
            ->route('admin.rentals.show', $rental)
            ->with('success', 'Alteração forçada aplicada e registada no histórico de ações.');
    }
}
