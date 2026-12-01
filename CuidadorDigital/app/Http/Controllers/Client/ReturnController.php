<?php

namespace App\Http\Controllers\Client;

use App\Exceptions\InvalidRentalTransition;
use App\Facades\Rentals;
use App\Http\Controllers\Controller;
use App\Models\RentalRecord;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class ReturnController extends Controller
{
    public function store(RentalRecord $rental): RedirectResponse
    {
        Gate::authorize('return', $rental);

        try {
            Rentals::return($rental, today());
        } catch (InvalidRentalTransition $e) {
            return redirect()
                ->route('client.rentals.show', $rental)
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('client.rentals.show', $rental)
            ->with('success', 'Devolução registada. Obrigado!');
    }
}
