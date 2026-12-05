<?php

namespace App\Http\Controllers\Admin;

use App\Facades\Rentals;
use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Category;
use App\Models\Order;
use App\Models\Technician;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $admin = $request->user('admin');

        $type = $request->query('type');
        $status = $request->query('status');
        $categoryId = $request->filled('category') && is_numeric($request->query('category'))
            ? (int) $request->query('category')
            : null;
        $showClaimed = $admin->isFull() && $request->boolean('show_claimed');

        $categories = Category::query()->orderBy('name')->get();
        $selectedCategory = $categoryId !== null
            ? $categories->firstWhere('id_category', $categoryId)
            : null;
        if ($selectedCategory === null) {
            $categoryId = null;
        }

        $query = Order::query()
            ->with(['client', 'rental.equipment.category', 'technicians', 'leadTechnician', 'claimedBy'])
            ->orderByDesc('id');

        if (in_array($type, ['support', 'extension'], true)) {
            $query->where('type', $type);
        }

        if ($categoryId !== null) {
            $query->whereHas('rental.equipment', fn ($q) => $q->where('id_category', $categoryId));
        }

        $cutoff = now()->subDays(Order::CLAIM_TTL_DAYS);

        if (! $showClaimed) {
            $query->where(function ($q) use ($admin, $cutoff): void {
                $q->where('status', '!=', 'pending')
                    ->orWhereNull('claimed_by_admin_id')
                    ->orWhere('claimed_by_admin_id', $admin->id_admin)
                    ->orWhereNull('claimed_at')
                    ->orWhere('claimed_at', '<=', $cutoff);
            });
        }

        $statusBreakdown = [
            'pending' => (clone $query)->where('status', 'pending')->count(),
            'approved' => (clone $query)->where('status', 'approved')->count(),
            'completed' => (clone $query)->where('status', 'completed')->count(),
            'rejected' => (clone $query)->where('status', 'rejected')->count(),
        ];

        if (in_array($status, ['pending', 'approved', 'completed', 'rejected'], true)) {
            $query->where('status', $status);
        }

        $orders = $query->paginate(15)->withQueryString();

        return view('admin.orders.index', [
            'admin' => $admin,
            'orders' => $orders,
            'categories' => $categories,
            'selectedCategory' => $selectedCategory,
            'statusBreakdown' => $statusBreakdown,
            'filters' => [
                'type' => $type,
                'status' => $status,
                'category' => $categoryId,
                'show_claimed' => $showClaimed,
            ],
        ]);
    }

    public function show(Order $order): View
    {
        $order->load(['client', 'rental.equipment.specification', 'rental.equipment.category', 'rental.destination', 'technicians', 'leadTechnician', 'claimedBy']);

        $assignedIds = $order->technicians->pluck('id_technician')->all();

        $technicians = Technician::query()
            ->with('baseLocation')
            ->where(function ($q) use ($assignedIds): void {
                $q->where('status', 1);
                if ($assignedIds !== []) {
                    $q->orWhereIn('id_technician', $assignedIds);
                }
            })
            ->orderBy('name')
            ->get();

        return view('admin.orders.show', [
            'order' => $order,
            'technicians' => $technicians,
            'assignedIds' => $assignedIds,
        ]);
    }

    public function update(Request $request, Order $order): RedirectResponse
    {
        $admin = $request->user('admin');

        if ($order->isClaimedByOther($admin) && ! $admin->isFull()) {
            return redirect()
                ->route('admin.orders.show', $order)
                ->with('error', 'Este pedido está a ser tratado por outro administrador.');
        }

        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in(['pending', 'approved', 'completed', 'rejected'])],
            'technicians' => ['nullable', 'array'],
            'technicians.*' => ['integer', 'exists:technician,id_technician'],
            'lead_technician' => ['nullable', 'integer', 'exists:technician,id_technician'],
        ], [], [
            'status' => 'estado do pedido',
            'technicians' => 'técnicos atribuídos',
            'lead_technician' => 'técnico responsável',
        ]);

        $technicianIds = null;
        if ($order->type === 'support') {
            $technicianIds = array_values(array_unique(array_map('intval', $validated['technicians'] ?? [])));

            // Place the explicitly chosen lead technician first so ResolveOrderCommand assigns them as lead.
            if (! empty($validated['lead_technician'])) {
                $leadId = (int) $validated['lead_technician'];
                $technicianIds = array_values(array_unique(array_merge([$leadId], $technicianIds)));
            }
        }

        Rentals::resolveOrder(
            order: $order,
            status: (string) $validated['status'],
            by: $admin,
            technicianIds: $technicianIds,
        );

        return redirect()
            ->route('admin.orders.show', $order)
            ->with('success', 'Pedido atualizado e ação registada no histórico.');
    }
}
