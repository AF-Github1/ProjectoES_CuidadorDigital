<?php

namespace App\Http\Controllers\Client;

use App\Enums\RentalStatus;
use App\Http\Controllers\Controller;
use App\Models\Location;
use App\Models\RentalRecord;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class WorksiteController extends Controller
{
    public function index(Request $request): View
    {
        $client = $request->user('client');

        $worksites = $client->worksites()
            ->where('type', 'worksite')
            ->orderBy('name')
            ->get();

        $activeRentalCounts = RentalRecord::query()
            ->where('id_user', $client->id_user)
            ->whereIn('id_location', $worksites->pluck('id_location'))
            ->whereIn('order_status', [
                RentalStatus::PendingPayment->value,
                RentalStatus::Reserved->value,
                RentalStatus::Active->value,
            ])
            ->selectRaw('id_location, COUNT(*) as total')
            ->groupBy('id_location')
            ->pluck('total', 'id_location');

        return view('client.worksites.index', [
            'worksites' => $worksites,
            'activeRentalCounts' => $activeRentalCounts,
        ]);
    }

    public function create(): View
    {
        return view('client.worksites.create', [
            'municipalities' => array_keys(config('rentals.municipalities', [])),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $client = $request->user('client');
        $validated = $this->validateWorksite($request);

        $municipality = (string) $validated['municipality'];
        [$lat, $lng] = $this->municipalityCoordinates($municipality);
        $address = trim((string) $validated['address']);

        Location::create([
            'name' => trim((string) $validated['name']),
            'address' => str_contains(mb_strtolower($address), mb_strtolower($municipality))
                ? $address
                : "{$address}, {$municipality}",
            'postal_code' => $validated['postal_code'] ?? null,
            'type' => 'worksite',
            'latitude' => $lat,
            'longitude' => $lng,
            'id_technician' => null,
            'id_user' => $client->id_user,
        ]);

        return redirect()
            ->route('client.worksites.index')
            ->with('success', 'Obra adicionada com sucesso.');
    }

    public function edit(Request $request, Location $worksite): View
    {
        $this->ensureOwnWorksite($request, $worksite);

        return view('client.worksites.edit', [
            'worksite' => $worksite,
            'municipalities' => array_keys(config('rentals.municipalities', [])),
            'selectedMunicipality' => $this->detectMunicipality($worksite),
        ]);
    }

    public function update(Request $request, Location $worksite): RedirectResponse
    {
        $this->ensureOwnWorksite($request, $worksite);
        $validated = $this->validateWorksite($request);

        $municipality = (string) $validated['municipality'];
        [$lat, $lng] = $this->municipalityCoordinates($municipality);
        $address = trim((string) $validated['address']);

        $worksite->update([
            'name' => trim((string) $validated['name']),
            'address' => str_contains(mb_strtolower($address), mb_strtolower($municipality))
                ? $address
                : "{$address}, {$municipality}",
            'postal_code' => $validated['postal_code'] ?? null,
            'latitude' => $lat,
            'longitude' => $lng,
        ]);

        return redirect()
            ->route('client.worksites.index')
            ->with('success', 'Obra atualizada com sucesso.');
    }

    public function destroy(Request $request, Location $worksite): RedirectResponse
    {
        $this->ensureOwnWorksite($request, $worksite);

        $inUse = RentalRecord::query()
            ->where('id_location', $worksite->id_location)
            ->whereIn('order_status', [
                RentalStatus::PendingPayment->value,
                RentalStatus::Reserved->value,
                RentalStatus::Active->value,
            ])
            ->exists();

        if ($inUse) {
            return redirect()
                ->route('client.worksites.index')
                ->with('error', 'Não é possível eliminar esta obra porque está associada a um aluguer ativo, reservado ou pendente.');
        }

        $worksite->delete();

        return redirect()
            ->route('client.worksites.index')
            ->with('success', 'Obra eliminada com sucesso.');
    }

    private function validateWorksite(Request $request): array
    {
        $municipalities = array_keys(config('rentals.municipalities', []));

        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'address' => ['required', 'string', 'max:255'],
            'postal_code' => ['nullable', 'string', 'max:20'],
            'municipality' => ['required', 'string', Rule::in($municipalities)],
        ], [
            'name.required' => 'Indique um nome identificador para a obra.',
            'address.required' => 'Indique a morada da obra.',
            'municipality.required' => 'Selecione o concelho da obra.',
            'municipality.in' => 'O concelho selecionado não é válido.',
        ], [
            'name' => 'nome da obra',
            'address' => 'morada',
            'postal_code' => 'código postal',
            'municipality' => 'concelho',
        ]);
    }

    private function municipalityCoordinates(string $municipality): array
    {
        $coords = config("rentals.municipalities.{$municipality}", [37.7412, -25.6756]);

        return [(float) $coords[0], (float) $coords[1]];
    }

    private function ensureOwnWorksite(Request $request, Location $worksite): void
    {
        $client = $request->user('client');

        if ($worksite->type !== 'worksite' || (int) $worksite->id_user !== (int) $client->id_user) {
            abort(403, 'Não tem permissão para gerir esta obra.');
        }
    }

    private function detectMunicipality(Location $worksite): ?string
    {
        $municipalities = config('rentals.municipalities', []);

        foreach ($municipalities as $name => [$lat, $lng]) {
            if (
                abs((float) $worksite->latitude - (float) $lat) < 0.001
                && abs((float) $worksite->longitude - (float) $lng) < 0.001
            ) {
                return $name;
            }
        }

        foreach (array_keys($municipalities) as $name) {
            if (str_contains(mb_strtolower((string) $worksite->address), mb_strtolower($name))) {
                return $name;
            }
        }

        return array_key_first($municipalities);
    }
}
