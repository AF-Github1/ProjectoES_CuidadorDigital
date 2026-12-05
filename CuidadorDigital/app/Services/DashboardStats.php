<?php

namespace App\Services;

use App\Enums\RentalStatus;
use App\Models\Client;
use App\Models\Equipment;
use App\Models\Order;
use App\Models\RentalRecord;
use App\Models\StatusRecord;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\DB;

class DashboardStats
{
    private const MONTHS_PT = [
        1 => 'jan',
        2 => 'fev',
        3 => 'mar',
        4 => 'abr',
        5 => 'mai',
        6 => 'jun',
        7 => 'jul',
        8 => 'ago',
        9 => 'set',
        10 => 'out',
        11 => 'nov',
        12 => 'dez',
    ];

    private static function paidStatuses(): array
    {
        return [
            RentalStatus::Reserved->value,
            RentalStatus::Active->value,
            RentalStatus::Returned->value,
        ];
    }

    public function usageByMonth(
        ?Client $client = null,
        int $months = 12,
        ?int $categoryId = null,
        bool $includeActive = true,
        bool $includeDiscarded = true,
    ): array {
        $buckets = $this->monthBuckets($months);
        $labels = array_column($buckets, 'label');
        $equipmentDays = array_fill(0, count($buckets), 0);
        $rentalsStarted = array_fill(0, count($buckets), 0);

        if (! $includeActive && ! $includeDiscarded) {
            return [
                'labels' => $labels,
                'equipment_days' => $equipmentDays,
                'rentals' => $rentalsStarted,
            ];
        }

        $paidRentals = $this->paidRentals($client, $categoryId, $includeActive, $includeDiscarded);

        foreach ($paidRentals as $rental) {
            $start = $rental->rental_date?->copy()->startOfDay();
            $end = ($rental->return_date ?? $rental->max_return_date)?->copy()->startOfDay();

            if ($start === null || $end === null) {
                continue;
            }

            if ($end->lessThan($start)) {
                $end = $start->copy();
            }

            $matchingEquipment = $this->filterEquipment(
                $rental->equipment,
                $categoryId,
                $includeActive,
                $includeDiscarded
            );
            $unitCount = $matchingEquipment->count();

            if ($unitCount <= 0 && ($categoryId !== null || ! $includeActive || ! $includeDiscarded)) {
                continue;
            }

            $startKey = $start->format('Y-m');

            foreach ($buckets as $index => $bucket) {
                if ($bucket['key'] === $startKey) {
                    $rentalsStarted[$index]++;
                }

                if ($unitCount <= 0) {
                    continue;
                }

                $overlapStart = $start->greaterThan($bucket['start']) ? $start : $bucket['start'];
                $overlapEnd = $end->lessThan($bucket['end']) ? $end : $bucket['end'];

                if ($overlapStart->lessThanOrEqualTo($overlapEnd)) {
                    $daysInMonth = (int) round($overlapStart->diffInDays($overlapEnd)) + 1;
                    $equipmentDays[$index] += $daysInMonth * $unitCount;
                }
            }
        }

        return [
            'labels' => $labels,
            'equipment_days' => $equipmentDays,
            'rentals' => $rentalsStarted,
        ];
    }

    public function spendByMonth(
        ?Client $client = null,
        int $months = 12,
        ?int $categoryId = null,
        bool $includeActive = true,
        bool $includeDiscarded = true,
    ): array {
        $buckets = $this->monthBuckets($months);
        $labels = array_column($buckets, 'label');
        $amounts = array_fill(0, count($buckets), 0.0);

        if (! $includeActive && ! $includeDiscarded) {
            return [
                'labels' => $labels,
                'amounts' => $amounts,
            ];
        }

        $indexByKey = [];
        foreach ($buckets as $index => $bucket) {
            $indexByKey[$bucket['key']] = $index;
        }

        $needsProration = $categoryId !== null || ! $includeActive || ! $includeDiscarded;

        foreach ($this->paidRentals($client, $categoryId, $includeActive, $includeDiscarded) as $rental) {
            $start = $rental->rental_date?->copy()->startOfDay();
            if ($start === null) {
                continue;
            }

            $key = $start->format('Y-m');
            if (isset($indexByKey[$key])) {
                $price = (float) ($rental->price ?? 0.0);
                if ($needsProration) {
                    $totalUnits = $rental->equipment->count();
                    $matchingUnits = $this->filterEquipment(
                        $rental->equipment,
                        $categoryId,
                        $includeActive,
                        $includeDiscarded
                    )->count();
                    $price = $totalUnits > 0 ? $price * ($matchingUnits / $totalUnits) : 0.0;
                }
                $amounts[$indexByKey[$key]] += $price;
            }
        }

        return [
            'labels' => $labels,
            'amounts' => array_map(fn (float $v): float => round($v, 2), $amounts),
        ];
    }

    public function averageSpend(?Client $client = null): array
    {
        $paidRentals = $this->paidRentals($client);

        if ($paidRentals->isEmpty()) {
            return [
                'week' => 0.0,
                'month' => 0.0,
                'year' => 0.0,
                'total' => 0.0,
            ];
        }

        $total = round(
            (float) $paidRentals->sum(fn (RentalRecord $r): float => (float) ($r->price ?? 0.0)),
            2
        );

        $first = null;
        foreach ($paidRentals as $rental) {
            if ($rental->rental_date === null) {
                continue;
            }
            $candidate = $rental->rental_date->copy()->startOfDay();
            if ($first === null || $candidate->lessThan($first)) {
                $first = $candidate;
            }
        }

        if ($first === null) {
            return [
                'week' => 0.0,
                'month' => 0.0,
                'year' => 0.0,
                'total' => $total,
            ];
        }

        $today = today()->startOfDay();
        $days = $first->isFuture()
            ? 1
            : max(1, (int) round($first->diffInDays($today)) + 1);

        $weeks = max(1, (int) ceil($days / 7));
        $months = max(1.0, $days / 30.4375);
        $years = max(1.0, $days / 365.25);

        return [
            'week' => round($total / $weeks, 2),
            'month' => round($total / $months, 2),
            'year' => round($total / $years, 2),
            'total' => $total,
        ];
    }

    /**
     *     active: int,
     *     reserved: int,
     *     pending_payment: int,
     *     open_support: int,
     *     overdue: int,
     *     returned: int,
     *     cancelled: int,
     *     first_pending_id: ?int
     * }
     */
    public function statusCounts(?Client $client = null, ?int $categoryId = null): array
    {
        $rentals = RentalRecord::query()
            ->when($client !== null, fn ($q) => $q->where('id_user', $client->id_user))
            ->when($categoryId !== null, fn ($q) => $q->whereHas('equipment', fn ($eq) => $eq->where('id_category', $categoryId)))
            ->get(['id_record', 'order_status', 'max_return_date']);

        $active = 0;
        $reserved = 0;
        $pendingPayment = 0;
        $overdue = 0;
        $returned = 0;
        $cancelled = 0;
        $firstPendingId = null;

        $today = today()->startOfDay();

        foreach ($rentals as $rental) {
            match ($rental->order_status) {
                RentalStatus::Active => $active++,
                RentalStatus::Reserved => $reserved++,
                RentalStatus::PendingPayment => $pendingPayment++,
                RentalStatus::Returned => $returned++,
                RentalStatus::Cancelled => $cancelled++,
            };

            if ($rental->order_status === RentalStatus::PendingPayment && $firstPendingId === null) {
                $firstPendingId = (int) $rental->id_record;
            }

            if (
                $rental->order_status === RentalStatus::Active
                && $rental->max_return_date !== null
                && $rental->max_return_date->copy()->startOfDay()->lessThan($today)
            ) {
                $overdue++;
            }
        }

        $openSupport = Order::query()
            ->where('type', 'support')
            ->whereIn('status', ['pending', 'approved'])
            ->when($client !== null, fn ($q) => $q->where('user', $client->id_user))
            ->when($categoryId !== null, fn ($q) => $q->whereHas('rental.equipment', fn ($eq) => $eq->where('id_category', $categoryId)))
            ->count();

        return [
            'active' => $active,
            'reserved' => $reserved,
            'pending_payment' => $pendingPayment,
            'open_support' => $openSupport,
            'overdue' => $overdue,
            'returned' => $returned,
            'cancelled' => $cancelled,
            'first_pending_id' => $firstPendingId,
        ];
    }

    public function rentedEquipment(Client $client, string $filter = 'all', int $perPage = 10): LengthAwarePaginator
    {
        $query = $client->rentals()
            ->with(['equipment.specification', 'equipment.category', 'destination'])
            ->orderByDesc('rental_date')
            ->orderByDesc('id_record');

        if ($filter === 'current') {
            $query->whereIn('order_status', RentalStatus::blockingValues());
        }

        $rows = collect();

        foreach ($query->get() as $rental) {
            $unitCount = max(1, $rental->equipment->count());
            $linePrice = round((float) ($rental->price ?? 0.0) / $unitCount, 2);
            $destinationLabel = $rental->destination
                ? ($rental->destination->name ?? $rental->destination->address)
                : 'Armazém';

            foreach ($rental->equipment as $unit) {
                $rows->push([
                    'equipment' => $unit,
                    'rental' => $rental,
                    'destination_label' => $destinationLabel,
                    'line_price' => $linePrice,
                    'is_overdue' => $rental->isOverdue(),
                ]);
            }
        }

        $page = Paginator::resolveCurrentPage();
        $sliced = $rows->forPage($page, $perPage)->values();

        return (new LengthAwarePaginator(
            $sliced,
            $rows->count(),
            $perPage,
            $page,
            ['path' => Paginator::resolveCurrentPath()]
        ))->withQueryString();
    }

    public function fleetCounts(?int $categoryId = null): array
    {
        $total = Equipment::query()
            ->when($categoryId !== null, fn ($q) => $q->where('id_category', $categoryId))
            ->count();
        $today = today()->startOfDay();
        $todayDate = $today->toDateString();

        $maintenancePins = StatusRecord::query()
            ->activeBetween($today, $today->copy()->endOfDay())
            ->whereHas('equipment', function ($eq) use ($categoryId): void {
                $eq->whereNull('equipment.deleted_at')
                    ->when($categoryId !== null, fn ($q) => $q->where('equipment.id_category', $categoryId));
            })
            ->distinct()
            ->pluck('pin')
            ->map(fn ($pin): int => (int) $pin)
            ->all();

        $rentedPinsQuery = DB::table('equipment_order')
            ->join('rental_record', 'equipment_order.id_record', '=', 'rental_record.id_record')
            ->join('equipment', 'equipment_order.pin', '=', 'equipment.pin')
            ->whereNull('equipment.deleted_at')
            ->whereIn('rental_record.order_status', RentalStatus::blockingValues())
            ->whereDate('rental_record.rental_date', '<=', $todayDate)
            ->where(function ($q) use ($todayDate): void {
                $q->whereDate('rental_record.max_return_date', '>=', $todayDate)
                    ->orWhere(function ($overdue) use ($todayDate): void {
                        $overdue->where('rental_record.order_status', RentalStatus::Active->value)
                            ->whereDate('rental_record.max_return_date', '<', $todayDate);
                    });
            });

        if ($categoryId !== null) {
            $rentedPinsQuery->where('equipment.id_category', $categoryId);
        }

        $rentedPins = $rentedPinsQuery
            ->distinct()
            ->pluck('equipment_order.pin')
            ->map(fn ($pin): int => (int) $pin)
            ->all();

        $maintenanceSet = array_flip($maintenancePins);
        $rentedNotMaintenance = array_filter(
            $rentedPins,
            fn (int $pin): bool => ! isset($maintenanceSet[$pin])
        );

        $maintenance = count($maintenancePins);
        $rented = count($rentedNotMaintenance);
        $available = max(0, $total - $maintenance - $rented);

        return [
            'total' => $total,
            'available' => $available,
            'rented' => $rented,
            'maintenance' => $maintenance,
        ];
    }

    public function revenueSummary(
        ?int $categoryId = null,
        bool $includeActive = true,
        bool $includeDiscarded = true,
    ): array {
        $spend = $this->spendByMonth(null, 12, $categoryId, $includeActive, $includeDiscarded);
        $amounts = $spend['amounts'];

        return [
            'this_month' => $amounts !== [] ? (float) $amounts[count($amounts) - 1] : 0.0,
            'last_12_months' => round(array_sum($amounts), 2),
        ];
    }

    public function topCategoriesByEquipmentDays(
        int $limit = 5,
        int $months = 12,
        bool $includeActive = true,
        bool $includeDiscarded = true,
    ): array {
        if (! $includeActive && ! $includeDiscarded) {
            return [
                'labels' => [],
                'equipment_days' => [],
                'active_days' => [],
                'discarded_days' => [],
            ];
        }

        $buckets = $this->monthBuckets($months);
        $windowStart = $buckets[0]['start'];
        $windowEnd = $buckets[count($buckets) - 1]['end'];

        $rentals = RentalRecord::query()
            ->with('equipment.category')
            ->whereIn('order_status', self::paidStatuses())
            ->get();

        $daysByCategory = [];
        $activeByCategory = [];
        $discardedByCategory = [];

        foreach ($rentals as $rental) {
            $start = $rental->rental_date?->copy()->startOfDay();
            $end = ($rental->return_date ?? $rental->max_return_date)?->copy()->startOfDay();

            if ($start === null || $end === null) {
                continue;
            }

            if ($end->lessThan($start)) {
                $end = $start->copy();
            }

            $overlapStart = $start->greaterThan($windowStart) ? $start : $windowStart;
            $overlapEnd = $end->lessThan($windowEnd) ? $end : $windowEnd;

            if ($overlapStart->greaterThan($overlapEnd)) {
                continue;
            }

            $days = (int) round($overlapStart->diffInDays($overlapEnd)) + 1;

            foreach ($rental->equipment as $unit) {
                $isDiscarded = $unit->trashed();
                if ($isDiscarded && ! $includeDiscarded) {
                    continue;
                }
                if (! $isDiscarded && ! $includeActive) {
                    continue;
                }

                $catName = $unit->category?->name ?? 'Sem categoria';
                $daysByCategory[$catName] = ($daysByCategory[$catName] ?? 0) + $days;
                if ($isDiscarded) {
                    $discardedByCategory[$catName] = ($discardedByCategory[$catName] ?? 0) + $days;
                } else {
                    $activeByCategory[$catName] = ($activeByCategory[$catName] ?? 0) + $days;
                }
            }
        }

        arsort($daysByCategory);
        $top = array_slice($daysByCategory, 0, $limit, true);
        $labels = array_keys($top);

        return [
            'labels' => $labels,
            'equipment_days' => array_values($top),
            'active_days' => array_map(fn (string $label): int => $activeByCategory[$label] ?? 0, $labels),
            'discarded_days' => array_map(fn (string $label): int => $discardedByCategory[$label] ?? 0, $labels),
        ];
    }

    public function clientSummaries(
        ?string $search = null,
        string $sort = 'name',
        string $direction = 'asc',
        int $perPage = 10,
    ): LengthAwarePaginator {
        $term = $search !== null ? trim($search) : '';

        $clients = Client::query()
            ->with('rentals')
            ->when($term !== '', function ($query) use ($term): void {
                $like = '%'.$term.'%';
                $query->where(function ($q) use ($like): void {
                    $q->where('name', 'like', $like)
                        ->orWhere('email', 'like', $like)
                        ->orWhere('phone', 'like', $like);
                });
            })
            ->get();

        $paidValues = self::paidStatuses();

        $rows = $clients->map(function (Client $client) use ($paidValues): array {
            $rentals = $client->rentals;
            $activeCount = $rentals->where('order_status', RentalStatus::Active)->count();
            $totalSpent = round(
                (float) $rentals
                    ->filter(fn (RentalRecord $r): bool => in_array($r->order_status->value, $paidValues, true))
                    ->sum(fn (RentalRecord $r): float => (float) ($r->price ?? 0.0)),
                2
            );
            $lastRentalDate = $rentals
                ->filter(fn (RentalRecord $r): bool => $r->rental_date !== null)
                ->sortByDesc(fn (RentalRecord $r): int => $r->rental_date->getTimestamp())
                ->first()?->rental_date;

            return [
                'client' => $client,
                'rentals_count' => $rentals->count(),
                'active_count' => $activeCount,
                'total_spent' => $totalSpent,
                'last_rental_date' => $lastRentalDate,
            ];
        });

        $descending = strtolower($direction) === 'desc';

        $sorted = $rows->sortBy(function (array $row) use ($sort): mixed {
            return match ($sort) {
                'rentals' => $row['rentals_count'],
                'active' => $row['active_count'],
                'spent' => $row['total_spent'],
                'last_rental' => $row['last_rental_date']?->getTimestamp() ?? 0,
                default => mb_strtolower($row['client']->name),
            };
        }, SORT_REGULAR, $descending)->values();

        $page = Paginator::resolveCurrentPage();
        $sliced = $sorted->forPage($page, $perPage)->values();

        return (new LengthAwarePaginator(
            $sliced,
            $sorted->count(),
            $perPage,
            $page,
            ['path' => Paginator::resolveCurrentPath()]
        ))->withQueryString();
    }

    private function paidRentals(
        ?Client $client,
        ?int $categoryId = null,
        bool $includeActive = true,
        bool $includeDiscarded = true,
    ): Collection {
        $filterByEquipment = $categoryId !== null || ! $includeActive || ! $includeDiscarded;

        return RentalRecord::query()
            ->with('equipment')
            ->whereIn('order_status', self::paidStatuses())
            ->when($client !== null, fn ($q) => $q->where('id_user', $client->id_user))
            ->when($filterByEquipment, function ($q) use ($categoryId, $includeActive, $includeDiscarded): void {
                $q->whereHas('equipment', function ($eq) use ($categoryId, $includeActive, $includeDiscarded): void {
                    if ($categoryId !== null) {
                        $eq->where('equipment.id_category', $categoryId);
                    }
                    if ($includeActive && ! $includeDiscarded) {
                        $eq->whereNull('equipment.deleted_at');
                    } elseif (! $includeActive && $includeDiscarded) {
                        $eq->whereNotNull('equipment.deleted_at');
                    }
                });
            })
            ->get();
    }

    private function filterEquipment(
        Collection $equipment,
        ?int $categoryId,
        bool $includeActive,
        bool $includeDiscarded,
    ): Collection {
        return $equipment->filter(function (Equipment $unit) use ($categoryId, $includeActive, $includeDiscarded): bool {
            if ($categoryId !== null && (int) $unit->id_category !== $categoryId) {
                return false;
            }

            return $unit->trashed() ? $includeDiscarded : $includeActive;
        });
    }

    private function monthBuckets(int $months): array
    {
        $months = max(1, $months);
        $currentMonthStart = today()->startOfMonth();
        $buckets = [];

        for ($i = $months - 1; $i >= 0; $i--) {
            $start = $currentMonthStart->copy()->subMonthsNoOverflow($i)->startOfDay();
            $end = $start->copy()->endOfMonth()->startOfDay();
            $monthName = self::MONTHS_PT[(int) $start->month] ?? $start->format('m');

            $buckets[] = [
                'key' => $start->format('Y-m'),
                'label' => "{$monthName} {$start->year}",
                'start' => $start,
                'end' => $end,
            ];
        }

        return $buckets;
    }
}
