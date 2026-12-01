<?php

namespace App\Http\Controllers\Admin;

use App\Enums\RentalStatus;
use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Category;
use App\Models\Order;
use App\Models\RentalRecord;
use App\Services\DashboardStats;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, DashboardStats $stats): View
    {
        $admin = $request->user('admin');

        $categories = Category::query()->orderBy('name')->get();
        $categoryId = $request->filled('category') && is_numeric($request->query('category'))
            ? (int) $request->query('category')
            : null;
        $selectedCategory = $categoryId !== null
            ? $categories->firstWhere('id_category', $categoryId)
            : null;
        if ($selectedCategory === null) {
            $categoryId = null;
        }

        $orderCategoryId = $request->filled('order_category') && is_numeric($request->query('order_category'))
            ? (int) $request->query('order_category')
            : null;
        $selectedOrderCategory = $orderCategoryId !== null
            ? $categories->firstWhere('id_category', $orderCategoryId)
            : null;
        if ($selectedOrderCategory === null) {
            $orderCategoryId = null;
        }

        $showClaimed = $admin->isFull() && $request->boolean('show_claimed');

        $fleet = $stats->fleetCounts($categoryId);
        $counts = $stats->statusCounts(null, $categoryId);
        $revenue = $stats->revenueSummary($categoryId);
        $usage = $stats->usageByMonth(null, 12, $categoryId);
        $spend = $stats->spendByMonth(null, 12, $categoryId);
        $topCategories = $stats->topCategoriesByEquipmentDays(5, 12);

        $search = $request->query('q');
        $sort = $request->query('sort', 'name');
        $dir = $request->query('dir', 'asc');
        $clients = $stats->clientSummaries($search, $sort, $dir, 10);

        $overdueRentals = RentalRecord::query()
            ->with(['client', 'equipment.specification', 'equipment.category', 'claimedBy'])
            ->where('order_status', RentalStatus::Active->value)
            ->whereDate('max_return_date', '<', today()->toDateString())
            ->visibleInQueueFor($admin, $showClaimed)
            ->orderBy('max_return_date')
            ->limit(25)
            ->get();

        $pendingOrders = Order::query()
            ->with(['client', 'rental.equipment.category', 'technicians', 'claimedBy'])
            ->where('status', 'pending')
            ->when($orderCategoryId !== null, fn ($q) => $q->whereHas('rental.equipment', fn ($eq) => $eq->where('id_category', $orderCategoryId)))
            ->visibleInQueueFor($admin, $showClaimed)
            ->orderByDesc('id')
            ->limit(25)
            ->get();

        $cutoff = now()->subDays(Order::CLAIM_TTL_DAYS);
        $hiddenClaimedRentalsCount = RentalRecord::query()
            ->where('order_status', RentalStatus::Active->value)
            ->whereDate('max_return_date', '<', today()->toDateString())
            ->whereNotNull('claimed_by_admin_id')
            ->where('claimed_by_admin_id', '!=', $admin->id_admin)
            ->where('claimed_at', '>=', $cutoff)
            ->count();

        $hiddenClaimedOrdersCount = Order::query()
            ->where('status', 'pending')
            ->whereNotNull('claimed_by_admin_id')
            ->where('claimed_by_admin_id', '!=', $admin->id_admin)
            ->where('claimed_at', '>=', $cutoff)
            ->count();

        $hiddenClaimedCount = $hiddenClaimedRentalsCount + $hiddenClaimedOrdersCount;

        $myClaimedCount = $overdueRentals->filter(fn (RentalRecord $r): bool => $r->isClaimedBy($admin))->count()
            + $pendingOrders->filter(fn (Order $o): bool => $o->isClaimedBy($admin))->count();

        $recentRentals = RentalRecord::query()
            ->with(['client', 'equipment.specification', 'equipment.category', 'claimedBy'])
            ->when($categoryId !== null, fn ($q) => $q->whereHas('equipment', fn ($eq) => $eq->where('id_category', $categoryId)))
            ->orderByDesc('id_record')
            ->limit(20)
            ->get();

        $recentOrdersQuery = Order::query()
            ->with(['client', 'rental.equipment.category', 'technicians', 'claimedBy'])
            ->when($orderCategoryId !== null, fn ($q) => $q->whereHas('rental.equipment', fn ($eq) => $eq->where('id_category', $orderCategoryId)))
            ->orderByDesc('id');

        if (! $showClaimed) {
            $recentOrdersQuery->where(function ($q) use ($admin, $cutoff): void {
                $q->where('status', '!=', 'pending')
                    ->orWhereNull('claimed_by_admin_id')
                    ->orWhere('claimed_by_admin_id', $admin->id_admin)
                    ->orWhereNull('claimed_at')
                    ->orWhere('claimed_at', '<', $cutoff);
            });
        }

        $recentOrders = $recentOrdersQuery->limit(20)->get();

        $allowedTabs = ['alerts', 'stats', 'clients', 'rentals', 'orders'];
        $requestedTab = $request->query('tab');
        if (is_string($requestedTab) && in_array($requestedTab, $allowedTabs, true)) {
            $activeTab = $requestedTab;
        } elseif ($request->filled('q') || $request->filled('sort') || $request->filled('page')) {
            $activeTab = 'clients';
        } elseif ($categoryId !== null) {
            $activeTab = 'stats';
        } elseif ($orderCategoryId !== null) {
            $activeTab = 'orders';
        } else {
            $activeTab = 'alerts';
        }

        $scopeSuffix = $selectedCategory ? " ({$selectedCategory->name})" : ' (global)';

        $usageChartConfig = [
            'type' => 'line',
            'data' => [
                'labels' => $usage['labels'],
                'datasets' => [
                    [
                        'label' => 'Dias-equipamento'.$scopeSuffix,
                        'data' => $usage['equipment_days'],
                        'borderColorToken' => '--color-brand-600',
                        'backgroundColorToken' => '--color-brand-500',
                        'backgroundAlpha' => 0.15,
                        'fill' => true,
                        'tension' => 0.25,
                        'borderWidth' => 2,
                        'yAxisID' => 'y',
                    ],
                    [
                        'label' => 'Alugueres iniciados',
                        'data' => $usage['rentals'],
                        'borderColorToken' => '--color-secondary',
                        'backgroundColorToken' => '--color-secondary',
                        'backgroundAlpha' => 0.08,
                        'fill' => false,
                        'tension' => 0.25,
                        'borderWidth' => 2,
                        'borderDash' => [5, 5],
                        'yAxisID' => 'y1',
                    ],
                ],
            ],
            'options' => [
                'interaction' => ['mode' => 'index', 'intersect' => false],
                'scales' => [
                    'y' => [
                        'type' => 'linear',
                        'position' => 'left',
                        'beginAtZero' => true,
                        'title' => ['display' => true, 'text' => 'Dias-equipamento'],
                    ],
                    'y1' => [
                        'type' => 'linear',
                        'position' => 'right',
                        'beginAtZero' => true,
                        'grid' => ['drawOnChartArea' => false],
                        'ticks' => ['precision' => 0],
                        'title' => ['display' => true, 'text' => 'Alugueres'],
                    ],
                ],
            ],
        ];

        $revenueChartConfig = [
            'type' => 'bar',
            'data' => [
                'labels' => $spend['labels'],
                'datasets' => [
                    [
                        'label' => 'Receita mensal (€)'.$scopeSuffix,
                        'data' => $spend['amounts'],
                        'backgroundColorToken' => '--color-brand-500',
                        'backgroundAlpha' => 0.85,
                        'borderColorToken' => '--color-brand-700',
                        'borderWidth' => 1,
                    ],
                ],
            ],
            'options' => [
                'scales' => [
                    'y' => [
                        'beginAtZero' => true,
                        'title' => ['display' => true, 'text' => 'Euros (€)'],
                    ],
                ],
            ],
        ];

        $topCategoriesChartConfig = [
            'type' => 'bar',
            'data' => [
                'labels' => $topCategories['labels'],
                'datasets' => [
                    [
                        'label' => 'Dias-equipamento (12 meses)',
                        'data' => $topCategories['equipment_days'],
                        'backgroundColorToken' => '--color-secondary',
                        'backgroundAlpha' => 0.85,
                        'borderColorToken' => '--color-brand-500',
                        'borderWidth' => 2,
                    ],
                ],
            ],
            'options' => [
                'indexAxis' => 'y',
                'scales' => [
                    'x' => [
                        'beginAtZero' => true,
                        'ticks' => ['precision' => 0],
                    ],
                ],
            ],
        ];

        return view('admin.dashboard', [
            'admin' => $admin,
            'activeTab' => $activeTab,
            'categories' => $categories,
            'categoryId' => $categoryId,
            'selectedCategory' => $selectedCategory,
            'orderCategoryId' => $orderCategoryId,
            'selectedOrderCategory' => $selectedOrderCategory,
            'showClaimed' => $showClaimed,
            'hiddenClaimedCount' => $hiddenClaimedCount,
            'myClaimedCount' => $myClaimedCount,
            'fleet' => $fleet,
            'counts' => $counts,
            'revenue' => $revenue,
            'usage' => $usage,
            'spend' => $spend,
            'topCategories' => $topCategories,
            'clients' => $clients,
            'search' => $search,
            'sort' => $sort,
            'dir' => $dir,
            'overdueRentals' => $overdueRentals,
            'pendingOrders' => $pendingOrders,
            'recentRentals' => $recentRentals,
            'recentOrders' => $recentOrders,
            'usageChartConfig' => $usageChartConfig,
            'revenueChartConfig' => $revenueChartConfig,
            'topCategoriesChartConfig' => $topCategoriesChartConfig,
        ]);
    }
}
