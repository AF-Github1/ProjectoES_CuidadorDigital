<?php

namespace App\Http\Controllers\Client;

use App\Exceptions\EquipmentUnavailable;
use App\Facades\Rentals;
use App\Http\Controllers\Controller;
use App\Http\Requests\CheckoutRequest;
use App\Models\Location;
use App\Services\CartService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use InvalidArgumentException;

class CheckoutController extends Controller
{
    public function create(Request $request, CartService $cart): View|RedirectResponse
    {
        $items = $cart->items();

        if ($items->isEmpty()) {
            return redirect()
                ->route('cart.index')
                ->with('error', 'O seu carrinho está vazio. Adicione pelo menos um equipamento antes de continuar.');
        }

        $client = $request->user('client');
        $worksites = $client->worksites()
            ->where('type', 'worksite')
            ->orderBy('name')
            ->get();

        $municipalities = array_keys(config('rentals.municipalities', []));
        $remembered = $cart->rememberedDates();

        $from = $request->query('from', $remembered['from']);
        $until = $request->query('until', $remembered['until']);
        $destinationMode = $request->query('destination_mode');
        $selectedLocationId = $request->query('id_location');
        $municipality = $request->query('municipality');

        if (! in_array($destinationMode, ['pickup', 'existing', 'new'], true)) {
            if (filled($selectedLocationId)) {
                $destinationMode = 'existing';
            } elseif (filled($municipality) || $request->filled('address')) {
                $destinationMode = 'new';
            } else {
                $destinationMode = 'pickup';
            }
        }

        $quote = null;
        $quoteError = null;

        if (filled($from) && filled($until)) {
            try {
                $fromDate = Carbon::parse((string) $from);
                $untilDate = Carbon::parse((string) $until);

                $previewDestination = $this->resolvePreviewDestination(
                    $client->id_user,
                    $destinationMode,
                    $selectedLocationId,
                    $municipality
                );

                $quote = Rentals::quote(
                    $client,
                    $items->pluck('pin')->map(fn ($p): int => (int) $p)->all(),
                    $fromDate,
                    $untilDate,
                    $previewDestination
                );
            } catch (EquipmentUnavailable|InvalidArgumentException $e) {
                $quoteError = $e->getMessage();
            } catch (\Throwable) {
                $quoteError = 'Datas inválidas. Verifique o período selecionado.';
            }
        }

        return view('checkout.create', [
            'items' => $items,
            'worksites' => $worksites,
            'municipalities' => $municipalities,
            'from' => $from,
            'until' => $until,
            'destinationMode' => $destinationMode,
            'selectedLocationId' => $selectedLocationId,
            'municipality' => $municipality,
            'quote' => $quote,
            'quoteError' => $quoteError,
        ]);
    }

    public function store(CheckoutRequest $request, CartService $cart): RedirectResponse
    {
        $items = $cart->items();
        $pins = $items->pluck('pin')->map(fn ($p): int => (int) $p)->all();

        if ($pins === []) {
            return redirect()
                ->route('cart.index')
                ->with('error', 'O seu carrinho está vazio. Adicione equipamentos antes de finalizar.');
        }

        $client = $request->user('client');

        try {
            $rental = DB::transaction(function () use ($request, $client, $pins) {
                $destination = null;

                if ($request->isCreatingWorksite()) {
                    $municipality = (string) $request->validated('municipality');
                    $coords = config("rentals.municipalities.{$municipality}", [37.7412, -25.6756]);
                    $address = trim((string) $request->validated('address'));
                    $name = trim((string) ($request->validated('worksite_name') ?? ''));

                    $destination = Location::create([
                        'name' => $name !== '' ? $name : "Obra {$municipality}",
                        'address' => str_contains(mb_strtolower($address), mb_strtolower($municipality))
                            ? $address
                            : "{$address}, {$municipality}",
                        'postal_code' => $request->validated('postal_code'),
                        'type' => 'worksite',
                        'latitude' => (float) $coords[0],
                        'longitude' => (float) $coords[1],
                        'id_technician' => null,
                        'id_user' => $client->id_user,
                    ]);
                } elseif ($request->filled('id_location')) {
                    $destination = Location::query()
                        ->where('id_location', $request->integer('id_location'))
                        ->where('id_user', $client->id_user)
                        ->where('type', 'worksite')
                        ->first();
                }

                return Rentals::create(
                    client: $client,
                    pins: $pins,
                    from: (string) $request->validated('from'),
                    until: (string) $request->validated('until'),
                    destination: $destination,
                    description: $request->validated('description'),
                );
            });
        } catch (EquipmentUnavailable|InvalidArgumentException $e) {
            return back()
                ->withInput()
                ->with('error', $e->getMessage());
        }

        $cart->clear();

        return redirect()
            ->route('payment.create', $rental)
            ->with('success', 'Reserva criada. Conclua o pagamento simulado para confirmar o seu aluguer.');
    }

    private function resolvePreviewDestination(
        int $clientId,
        string $mode,
        mixed $locationId,
        mixed $municipality,
    ): ?Location {
        if ($mode === 'existing' && filled($locationId)) {
            return Location::query()
                ->where('id_location', (int) $locationId)
                ->where('id_user', $clientId)
                ->where('type', 'worksite')
                ->first();
        }

        if ($mode === 'new' && filled($municipality)) {
            $coords = config("rentals.municipalities.{$municipality}");
            if (is_array($coords) && count($coords) === 2) {
                $temp = new Location([
                    'type' => 'worksite',
                    'id_user' => $clientId,
                    'latitude' => (float) $coords[0],
                    'longitude' => (float) $coords[1],
                ]);

                return $temp;
            }
        }

        return null;
    }
}
