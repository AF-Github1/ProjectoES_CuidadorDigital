<?php

namespace App\Http\Controllers\Client;

use App\Exceptions\EquipmentUnavailable;
use App\Exceptions\InvalidRentalTransition;
use App\Facades\Rentals;
use App\Http\Controllers\Controller;
use App\Http\Requests\PaymentRequest;
use App\Models\RentalRecord;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function create(Request $request, RentalRecord $rental): View|RedirectResponse
    {
        Gate::authorize('view', $rental);

        if (! $rental->state()->can('pay')) {
            return redirect()
                ->route('client.rentals.show', $rental)
                ->with('error', 'Este aluguer já não se encontra pendente de pagamento.');
        }

        $rental->load(['equipment.specification', 'equipment.location', 'destination', 'client']);

        return view('payments.create', [
            'rental' => $rental,
            'defaultHolder' => $request->user('client')->name,
            'defaultExpiry' => now()->addYears(2)->format('m/y'),
        ]);
    }

    public function store(PaymentRequest $request, RentalRecord $rental): RedirectResponse
    {
        Gate::authorize('view', $rental);

        try {
            Rentals::pay($rental, $request->toPaymentData());
        } catch (InvalidRentalTransition $e) {
            return redirect()
                ->route('client.rentals.show', $rental)
                ->with('error', $e->getMessage());
        } catch (EquipmentUnavailable $e) {
            return back()
                ->withInput($request->except(['card_cvc', 'card_number']))
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('payment.confirmation', $rental)
            ->with('success', 'Pagamento simulado confirmado! O equipamento ficou reservado para o período indicado.');
    }

    public function confirmation(RentalRecord $rental): View
    {
        Gate::authorize('view', $rental);

        $rental->load(['equipment.specification', 'destination', 'payments']);
        $payment = $rental->payments->sortByDesc('id_payment')->first();

        return view('payments.confirmation', [
            'rental' => $rental,
            'payment' => $payment,
        ]);
    }
}
