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

        $hasEquipmentFilter = $request->boolean('eq_filter');
        $includeActive = $hasEquipmentFilter ? $request->boolean('include_active') : true;
        $includeDiscarded = $hasEquipmentFilter ? $request->boolean('include_discarded') : true;

        $fleet = $stats->fleetCounts($categoryId);
        $counts = $stats->statusCounts(null, $categoryId);
        $revenue = $stats->revenueSummary($categoryId, $includeActive, $includeDiscarded);
        $usage = $stats->usageByMonth(null, 12, $categoryId, $includeActive, $includeDiscarded);
        $usageActive = $includeActive ? $stats->usageByMonth(null, 12, $categoryId, true, false) : null;
        $usageDiscarded = $includeDiscarded ? $stats->usageByMonth(null, 12, $categoryId, false, true) : null;
        $spend = $stats->spendByMonth(null, 12, $categoryId, $includeActive, $includeDiscarded);
        $spendActive = $includeActive ? $stats->spendByMonth(null, 12, $categoryId, true, false) : null;
        $spendDiscarded = $includeDiscarded ? $stats->spendByMonth(null, 12, $categoryId, false, true) : null;
        $topCategories = $stats->topCategoriesByEquipmentDays(5, 12, $includeActive, $includeDiscarded);

        $search = $request->query('q');
        $sort = $request->query('sort', 'name');
        $dir = $request->query('dir', 'asc');
        $clients = $stats->clientSummaries($search, $sort, $dir, 10);

        $overdueQuery = RentalRecord::query()
            ->where('order_status', RentalStatus::Active->value)
            ->whereDate('max_return_date', '<', today()->toDateString())
            ->visibleInQueueFor($admin, $showClaimed);

        $overdueTotalCount = (clone $overdueQuery)->count();

        $overdueRentals = $overdueQuery
            ->with(['client', 'equipment.specification', 'equipment.category', 'claimedBy'])
            ->orderBy('max_return_date')
            ->limit(25)
            ->get();

        $pendingOrdersQuery = Order::query()
            ->where('status', 'pending')
            ->visibleInQueueFor($admin, $showClaimed);

        $pendingOrdersTotalCount = (clone $pendingOrdersQuery)->count();

        $pendingOrders = $pendingOrdersQuery
            ->with(['client', 'rental.equipment.category', 'technicians', 'claimedBy'])
            ->orderByDesc('id')
            ->limit(25)
            ->get();

        $cutoff = now()->subDays(Order::CLAIM_TTL_DAYS);
        $hiddenClaimedRentalsCount = RentalRecord::query()
            ->where('order_status', RentalStatus::Active->value)
            ->whereDate('max_return_date', '<', today()->toDateString())
            ->whereNotNull('claimed_by_admin_id')
            ->where('claimed_by_admin_id', '!=', $admin->id_admin)
            ->where('claimed_at', '>', $cutoff)
            ->count();

        $hiddenClaimedOrdersCount = Order::query()
            ->where('status', 'pending')
            ->whereNotNull('claimed_by_admin_id')
            ->where('claimed_by_admin_id', '!=', $admin->id_admin)
            ->where('claimed_at', '>', $cutoff)
            ->count();

        $hiddenClaimedCount = $hiddenClaimedRentalsCount + $hiddenClaimedOrdersCount;

        $myClaimedCount = RentalRecord::query()
            ->where('order_status', RentalStatus::Active->value)
            ->whereDate('max_return_date', '<', today()->toDateString())
            ->where('claimed_by_admin_id', $admin->id_admin)
            ->where('claimed_at', '>', $cutoff)
            ->count()
            + Order::query()
                ->where('status', 'pending')
                ->where('claimed_by_admin_id', $admin->id_admin)
                ->where('claimed_at', '>', $cutoff)
                ->count();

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
        } elseif ($categoryId !== null || $hasEquipmentFilter) {
            $activeTab = 'stats';
        } elseif ($orderCategoryId !== null) {
            $activeTab = 'orders';
        } else {
            $activeTab = 'alerts';
        }

        $scopeSuffix = $selectedCategory ? " ({$selectedCategory->name})" : ' (global)';

        $usageDatasets = [];
        if ($includeActive && $usageActive !== null) {
            $usageDatasets[] = [
                'label' => 'Dias-equipamento (ativos)'.$scopeSuffix,
                'data' => $usageActive['equipment_days'],
                'borderColorToken' => '--color-brand-600',
                'backgroundColorToken' => '--color-brand-500',
                'backgroundAlpha' => 0.15,
                'fill' => true,
                'tension' => 0.25,
                'borderWidth' => 2,
                'yAxisID' => 'y',
            ];
        }
        if ($includeDiscarded && $usageDiscarded !== null) {
            $usageDatasets[] = [
                'label' => 'Dias-equipamento (descartados)'.$scopeSuffix,
                'data' => $usageDiscarded['equipment_days'],
                'borderColorToken' => '--color-ink-muted',
                'backgroundColorToken' => '--color-ink-muted',
                'backgroundAlpha' => 0.12,
                'fill' => true,
                'tension' => 0.25,
                'borderWidth' => 2,
                'borderDash' => [6, 3],
                'yAxisID' => 'y',
            ];
        }
        if ($includeActive || $includeDiscarded) {
            $usageDatasets[] = [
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
            ];
        }

        $usageChartConfig = [
            'type' => 'line',
            'data' => [
                'labels' => $usage['labels'],
                'datasets' => $usageDatasets,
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

        $revenueDatasets = [];
        if ($includeActive && $spendActive !== null) {
            $revenueDatasets[] = [
                'label' => 'Receita — Ativos (€)'.$scopeSuffix,
                'data' => $spendActive['amounts'],
                'backgroundColorToken' => '--color-brand-500',
                'backgroundAlpha' => 0.85,
                'borderColorToken' => '--color-brand-700',
                'borderWidth' => 1,
                'stack' => 'revenue',
            ];
        }
        if ($includeDiscarded && $spendDiscarded !== null) {
            $revenueDatasets[] = [
                'label' => 'Receita — Descartados (€)'.$scopeSuffix,
                'data' => $spendDiscarded['amounts'],
                'backgroundColorToken' => '--color-ink-muted',
                'backgroundAlpha' => 0.6,
                'borderColorToken' => '--color-secondary',
                'borderWidth' => 1,
                'stack' => 'revenue',
            ];
        }

        $revenueChartConfig = [
            'type' => 'bar',
            'data' => [
                'labels' => $spend['labels'],
                'datasets' => $revenueDatasets,
            ],
            'options' => [
                'scales' => [
                    'x' => [
                        'stacked' => true,
                    ],
                    'y' => [
                        'stacked' => true,
                        'beginAtZero' => true,
                        'title' => ['display' => true, 'text' => 'Euros (€)'],
                    ],
                ],
            ],
        ];

        $topCategoriesDatasets = [];
        if ($includeActive) {
            $topCategoriesDatasets[] = [
                'label' => 'Ativos (dias-equipamento)',
                'data' => $topCategories['active_days'],
                'backgroundColorToken' => '--color-secondary',
                'backgroundAlpha' => 0.85,
                'borderColorToken' => '--color-brand-500',
                'borderWidth' => 2,
                'stack' => 'categories',
            ];
        }
        if ($includeDiscarded) {
            $topCategoriesDatasets[] = [
                'label' => 'Descartados (dias-equipamento)',
                'data' => $topCategories['discarded_days'],
                'backgroundColorToken' => '--color-ink-muted',
                'backgroundAlpha' => 0.6,
                'borderColorToken' => '--color-secondary',
                'borderWidth' => 1,
                'stack' => 'categories',
            ];
        }

        $topCategoriesChartConfig = [
            'type' => 'bar',
            'data' => [
                'labels' => $topCategories['labels'],
                'datasets' => $topCategoriesDatasets,
            ],
            'options' => [
                'indexAxis' => 'y',
                'scales' => [
                    'x' => [
                        'stacked' => true,
                        'beginAtZero' => true,
                        'ticks' => ['precision' => 0],
                    ],
                    'y' => [
                        'stacked' => true,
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
            'includeActive' => $includeActive,
            'includeDiscarded' => $includeDiscarded,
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
            'overdueTotalCount' => $overdueTotalCount,
            'pendingOrders' => $pendingOrders,
            'pendingOrdersTotalCount' => $pendingOrdersTotalCount,
            'recentRentals' => $recentRentals,
            'recentOrders' => $recentOrders,
            'usageChartConfig' => $usageChartConfig,
            'revenueChartConfig' => $revenueChartConfig,
            'topCategoriesChartConfig' => $topCategoriesChartConfig,
        ]);
    }
}
