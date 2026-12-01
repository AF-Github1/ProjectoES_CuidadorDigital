<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\InvalidRentalTransition;
use App\Facades\Rentals;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\RentalRecord;
use App\Services\AdminActionLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TicketController extends Controller
{
    public function __construct(
        private AdminActionLogger $logger,
    ) {}

    public function claimOrder(Request $request, Order $order): RedirectResponse
    {
        $admin = $request->user('admin');

        if ($order->isClaimedByOther($admin) && ! $admin->isFull()) {
            return back()->with('error', 'Este pedido já está a ser tratado por outro administrador.');
        }

        $order->update([
            'claimed_by_admin_id' => $admin->id_admin,
            'claimed_at' => now(),
        ]);

        $this->logger->log($admin, "Assumiu o ticket do pedido #{$order->id}.");

        return back()->with('success', "Pedido #{$order->id} atribuído a si (em tratamento).");
    }

    public function releaseOrder(Request $request, Order $order): RedirectResponse
    {
        $admin = $request->user('admin');

        if ($order->isClaimedByOther($admin) && ! $admin->isFull()) {
            return back()->with('error', 'Apenas o responsável atual ou um administrador total pode libertar este ticket.');
        }

        $order->update([
            'claimed_by_admin_id' => null,
            'claimed_at' => null,
        ]);

        $this->logger->log($admin, "Devolveu o ticket do pedido #{$order->id} à lista de espera.");

        return back()->with('success', "Pedido #{$order->id} devolvido à lista de espera.");
    }

    public function resolveOrder(Request $request, Order $order): RedirectResponse
    {
        $admin = $request->user('admin');

        if ($order->isClaimedByOther($admin) && ! $admin->isFull()) {
            return back()->with('error', 'Este pedido está a ser tratado por outro administrador.');
        }

        $order->update([
            'claimed_by_admin_id' => null,
            'claimed_at' => null,
        ]);

        Rentals::resolveOrder($order, 'completed', $admin);

        return back()->with('success', "Pedido #{$order->id} encerrado como concluído.");
    }

    public function claimRental(Request $request, RentalRecord $rental): RedirectResponse
    {
        $admin = $request->user('admin');

        if ($rental->isClaimedByOther($admin) && ! $admin->isFull()) {
            return back()->with('error', 'Este atraso já está a ser tratado por outro administrador.');
        }

        $rental->update([
            'claimed_by_admin_id' => $admin->id_admin,
            'claimed_at' => now(),
        ]);

        $this->logger->log($admin, "Assumiu o ticket do aluguer em atraso #{$rental->id_record}.");

        return back()->with('success', "Aluguer #{$rental->id_record} marcado como em tratamento por si.");
    }

    public function releaseRental(Request $request, RentalRecord $rental): RedirectResponse
    {
        $admin = $request->user('admin');

        if ($rental->isClaimedByOther($admin) && ! $admin->isFull()) {
            return back()->with('error', 'Apenas o responsável atual ou um administrador total pode libertar este ticket.');
        }

        $rental->update([
            'claimed_by_admin_id' => null,
            'claimed_at' => null,
        ]);

        $this->logger->log($admin, "Devolveu o ticket do aluguer #{$rental->id_record} à lista de espera.");

        return back()->with('success', "Aluguer #{$rental->id_record} devolvido à lista de espera.");
    }

    public function resolveRental(Request $request, RentalRecord $rental): RedirectResponse
    {
        $admin = $request->user('admin');

        if ($rental->isClaimedByOther($admin) && ! $admin->isFull()) {
            return back()->with('error', 'Este aluguer em atraso está a ser tratado por outro administrador.');
        }

        try {
            $rental->update([
                'claimed_by_admin_id' => null,
                'claimed_at' => null,
            ]);
            Rentals::return($rental, today(), $admin);
        } catch (InvalidRentalTransition $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Aluguer #{$rental->id_record} encerrado (devolução forçada registada).");
    }
}
