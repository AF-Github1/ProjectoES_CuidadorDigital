<?php

namespace App\Http\Controllers\Client;

use App\Enums\RentalStatus;
use App\Exceptions\InvalidRentalTransition;
use App\Facades\Rentals;
use App\Http\Controllers\Controller;
use App\Models\RentalRecord;
use App\Services\PricingCalculator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class RentalController extends Controller
{
    public function index(Request $request): View
    {
        $client = $request->user('client');
        $tab = $request->query('tab', 'all');

        if (! in_array($tab, ['all', 'active', 'reserved', 'pending', 'history'], true)) {
            $tab = 'all';
        }

        $query = $client->rentals()
            ->with(['equipment.specification', 'destination'])
            ->orderByDesc('id_record');

        match ($tab) {
            'active' => $query->where('order_status', RentalStatus::Active->value),
            'reserved' => $query->where('order_status', RentalStatus::Reserved->value),
            'pending' => $query->where('order_status', RentalStatus::PendingPayment->value),
            'history' => $query->whereIn('order_status', [
                RentalStatus::Returned->value,
                RentalStatus::Cancelled->value,
            ]),
            default => null,
        };

        $rentals = $query->paginate(10)->withQueryString();

        $counts = [
            'all' => $client->rentals()->count(),
            'active' => $client->rentals()->where('order_status', RentalStatus::Active->value)->count(),
            'reserved' => $client->rentals()->where('order_status', RentalStatus::Reserved->value)->count(),
            'pending' => $client->rentals()->where('order_status', RentalStatus::PendingPayment->value)->count(),
            'history' => $client->rentals()->whereIn('order_status', [
                RentalStatus::Returned->value,
                RentalStatus::Cancelled->value,
            ])->count(),
        ];

        return view('client.rentals.index', [
            'rentals' => $rentals,
            'tab' => $tab,
            'counts' => $counts,
        ]);
    }

    public function show(RentalRecord $rental, PricingCalculator $pricing): View
    {
        Gate::authorize('view', $rental);

        $rental->load([
            'equipment.specification',
            'equipment.category',
            'equipment.location',
            'destination',
            'payments',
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

        return view('client.rentals.show', [
            'rental' => $rental,
            'quoteBreakdown' => $quoteBreakdown,
        ]);
    }

    public function cancel(Request $request, RentalRecord $rental): RedirectResponse
    {
        Gate::authorize('view', $rental);

        if (! $request->user('client')->can('cancel', $rental)) {
            return redirect()
                ->route('client.rentals.show', $rental)
                ->with('error', 'Não é possível cancelar um aluguer neste estado.');
        }

        try {
            Rentals::cancel($rental);
        } catch (InvalidRentalTransition $e) {
            return redirect()
                ->route('client.rentals.show', $rental)
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('client.rentals.show', $rental)
            ->with('success', 'Aluguer cancelado com sucesso. Os equipamentos foram libertados.');
    }
}
