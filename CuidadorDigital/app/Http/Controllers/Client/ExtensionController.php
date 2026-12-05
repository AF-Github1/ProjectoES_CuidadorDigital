<?php

namespace App\Http\Controllers\Client;

use App\Exceptions\EquipmentUnavailable;
use App\Exceptions\InvalidRentalTransition;
use App\Facades\Rentals;
use App\Http\Controllers\Controller;
use App\Http\Requests\ExtensionRequest;
use App\Models\RentalRecord;
use App\Services\AvailabilityService;
use App\Services\PricingCalculator;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use InvalidArgumentException;

class ExtensionController extends Controller
{
    public function create(
        Request $request,
        RentalRecord $rental,
        AvailabilityService $availability,
        PricingCalculator $pricing,
    ): View|RedirectResponse {
        Gate::authorize('extend', $rental);

        if (! $rental->state()->can('extend')) {
            return redirect()
                ->route('client.rentals.show', $rental)
                ->with('error', 'Não é possível prolongar um aluguer neste estado.');
        }

        $rental->load(['equipment.specification', 'destination']);

        $minNewUntil = $rental->max_return_date->copy()->addDay()->toDateString();
        $newUntil = $request->query('new_until');

        $quote = null;
        $discountPercent = 0;
        $conflictMessage = null;
        $dateError = null;

        if (filled($newUntil)) {
            try {
                $targetDate = Carbon::parse((string) $newUntil)->startOfDay();
                $currentMax = $rental->max_return_date->copy()->startOfDay();

                if ($targetDate->lessThanOrEqualTo($currentMax)) {
                    $dateError = 'A nova data de devolução deve ser posterior à data limite atual.';
                } else {
                    $extraFrom = $currentMax->copy()->addDay();
                    $allAvailable = true;

                    foreach ($rental->equipment as $unit) {
                        if (! $availability->isAvailable($unit, $extraFrom, $targetDate, $rental->id_record)) {
                            $allAvailable = false;
                            break;
                        }
                    }

                    if (! $allAvailable) {
                        $conflictDate = $availability->firstConflictDate(
                            $rental->equipment,
                            $extraFrom,
                            $targetDate,
                            $rental->id_record
                        ) ?? $extraFrom;

                        $conflictMessage = "Não é possível prolongar: o equipamento já está reservado a partir de {$conflictDate->format('d/m/Y')}.";
                    } else {
                        $quote = Rentals::quoteExtension($rental, $targetDate);
                        $newTotalDays = $rental->days() + $quote->days;
                        $discountPercent = (int) round($pricing->discountRateForDays($newTotalDays) * 100);
                    }
                }
            } catch (\Throwable) {
                $dateError = 'Indique uma data válida para o prolongamento.';
            }
        }

        return view('client.rentals.extend', [
            'rental' => $rental,
            'minNewUntil' => $minNewUntil,
            'newUntil' => $newUntil,
            'quote' => $quote,
            'discountPercent' => $discountPercent,
            'conflictMessage' => $conflictMessage,
            'dateError' => $dateError,
            'defaultHolder' => $request->user('client')->name,
            'defaultExpiry' => now()->addYears(2)->format('m/y'),
        ]);
    }

    public function store(
        ExtensionRequest $request,
        RentalRecord $rental,
        AvailabilityService $availability,
    ): RedirectResponse {
        Gate::authorize('extend', $rental);

        if (! $rental->state()->can('extend')) {
            return redirect()
                ->route('client.rentals.show', $rental)
                ->with('error', 'Não é possível prolongar um aluguer neste estado.');
        }

        $newUntil = $request->string('new_until')->toString();

        try {
            Rentals::extend($rental, $newUntil, $request->toPaymentData());
        } catch (InvalidRentalTransition $e) {
            return redirect()
                ->route('client.rentals.show', $rental)
                ->with('error', $e->getMessage());
        } catch (EquipmentUnavailable) {
            $rental->loadMissing('equipment');
            $extraFrom = $rental->max_return_date->copy()->startOfDay()->addDay();
            $targetDate = Carbon::parse($newUntil)->startOfDay();

            $conflictDate = $availability->firstConflictDate(
                $rental->equipment,
                $extraFrom,
                $targetDate,
                $rental->id_record
            ) ?? $extraFrom;

            return back()
                ->withInput($request->except(['card_cvc', 'card_number']))
                ->with('error', "Não é possível prolongar: o equipamento já está reservado a partir de {$conflictDate->format('d/m/Y')}.");
        } catch (InvalidArgumentException $e) {
            return back()
                ->withInput($request->except(['card_cvc', 'card_number']))
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('client.rentals.show', $rental)
            ->with('success', 'Prolongamento confirmado! A nova data limite e o pagamento foram registados.');
    }
}
