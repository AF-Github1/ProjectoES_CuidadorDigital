<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Equipment;
use App\Services\CartService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CartController extends Controller
{
    public function index(CartService $cart): View
    {
        $items = $cart->items();
        $dailyTotal = round(
            $items->sum(fn (Equipment $unit): float => (float) ($unit->specification?->time_price ?? 0.0)),
            2
        );

        return view('cart.index', [
            'items' => $items,
            'dailyTotal' => $dailyTotal,
            'rememberedDates' => $cart->rememberedDates(),
        ]);
    }

    public function store(Request $request, Equipment $equipment, CartService $cart): RedirectResponse
    {
        $added = $cart->add((int) $equipment->pin);

        if ($request->filled('from') && $request->filled('until')) {
            $cart->rememberDates(
                $request->string('from')->toString(),
                $request->string('until')->toString()
            );
        }

        if (! $added) {
            return redirect()
                ->route('cart.index')
                ->with('info', "{$equipment->name} já se encontra no seu carrinho.");
        }

        return redirect()
            ->route('cart.index')
            ->with('success', "{$equipment->name} adicionado ao carrinho.");
    }

    public function destroy(Equipment $equipment, CartService $cart): RedirectResponse
    {
        $cart->remove((int) $equipment->pin);

        return redirect()
            ->route('cart.index')
            ->with('success', 'Equipamento removido do carrinho.');
    }

    public function clear(CartService $cart): RedirectResponse
    {
        $cart->clear();

        return redirect()
            ->route('cart.index')
            ->with('success', 'O carrinho foi esvaziado.');
    }
}
