<?php

namespace App\Http\Controllers\Client;

use App\Enums\RentalStatus;
use App\Facades\Rentals;
use App\Http\Controllers\Controller;
use App\Http\Requests\SupportRequest;
use App\Models\RentalRecord;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class SupportRequestController extends Controller
{
    public const SUPPORT_TYPES = [
        'avaria' => 'Avaria',
        'manutencao' => 'Manutenção',
        'operacao' => 'Apoio à operação',
        'outro' => 'Outro',
    ];

    public function create(RentalRecord $rental): View|RedirectResponse
    {
        Gate::authorize('requestSupport', $rental);

        if (! $this->isAllowedState($rental)) {
            return redirect()
                ->route('client.rentals.show', $rental)
                ->with('error', 'Só é possível pedir assistência técnica para alugueres reservados ou ativos.');
        }

        $rental->load(['equipment.specification', 'destination']);

        return view('client.rentals.support', [
            'rental' => $rental,
            'supportTypes' => self::SUPPORT_TYPES,
        ]);
    }

    public function store(SupportRequest $request, RentalRecord $rental): RedirectResponse
    {
        Gate::authorize('requestSupport', $rental);

        if (! $this->isAllowedState($rental)) {
            return redirect()
                ->route('client.rentals.show', $rental)
                ->with('error', 'Só é possível pedir assistência técnica para alugueres reservados ou ativos.');
        }

        $order = Rentals::requestSupport(
            rental: $rental,
            description: $request->string('description')->toString(),
            technicians: $request->integer('technicians_requested'),
            supportType: $request->string('support_type')->toString(),
        );

        $assigned = $order->technicians;

        if ($assigned->isEmpty()) {
            $message = 'Pedido registado; aguarda atribuição de técnico.';
        } else {
            $names = $assigned->pluck('name')->implode(', ');
            $count = $assigned->count();
            $message = $count === 1
                ? "Pedido de assistência registado! 1 técnico atribuído: {$names}."
                : "Pedido de assistência registado! {$count} técnicos atribuídos: {$names}.";
        }

        return redirect()
            ->route('client.rentals.show', $rental)
            ->with('success', $message);
    }

    private function isAllowedState(RentalRecord $rental): bool
    {
        return in_array($rental->order_status, [
            RentalStatus::Reserved,
            RentalStatus::Active,
        ], true);
    }
}
