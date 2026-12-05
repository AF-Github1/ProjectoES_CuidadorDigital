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

        if ($order->status !== 'pending') {
            return back()->with('error', 'Apenas pedidos pendentes podem ser assumidos como ticket.');
        }

        $cutoff = now()->subDays(Order::CLAIM_TTL_DAYS)->toDateTimeString();

        // Atomic conditional claim avoids TOCTOU race between two admins claiming concurrently.
        $updated = Order::query()
            ->whereKey($order->getKey())
            ->where('status', 'pending')
            ->when(! $admin->isFull(), function ($q) use ($admin, $cutoff): void {
                $q->where(function ($sub) use ($admin, $cutoff): void {
                    $sub->whereNull('claimed_by_admin_id')
                        ->orWhereNull('claimed_at')
                        ->orWhere('claimed_at', '<=', $cutoff)
                        ->orWhere('claimed_by_admin_id', $admin->id_admin);
                });
            })
            ->update([
                'claimed_by_admin_id' => $admin->id_admin,
                'claimed_at' => now(),
            ]);

        if ($updated === 0) {
            return back()->with('error', 'Este pedido já está a ser tratado por outro administrador.');
        }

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

        Rentals::resolveOrder($order, 'completed', $admin);

        return back()->with('success', "Pedido #{$order->id} encerrado como concluído.");
    }

    public function claimRental(Request $request, RentalRecord $rental): RedirectResponse
    {
        $admin = $request->user('admin');

        if (! $rental->isOverdue()) {
            return back()->with('error', 'Apenas alugueres ativos em atraso podem ser assumidos como ticket.');
        }

        $cutoff = now()->subDays(RentalRecord::CLAIM_TTL_DAYS)->toDateTimeString();

        $updated = RentalRecord::query()
            ->whereKey($rental->getKey())
            ->when(! $admin->isFull(), function ($q) use ($admin, $cutoff): void {
                $q->where(function ($sub) use ($admin, $cutoff): void {
                    $sub->whereNull('claimed_by_admin_id')
                        ->orWhereNull('claimed_at')
                        ->orWhere('claimed_at', '<=', $cutoff)
                        ->orWhere('claimed_by_admin_id', $admin->id_admin);
                });
            })
            ->update([
                'claimed_by_admin_id' => $admin->id_admin,
                'claimed_at' => now(),
            ]);

        if ($updated === 0) {
            return back()->with('error', 'Este atraso já está a ser tratado por outro administrador.');
        }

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
            Rentals::return($rental, today(), $admin);
        } catch (InvalidRentalTransition $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Aluguer #{$rental->id_record} encerrado (devolução forçada registada).");
    }
}
