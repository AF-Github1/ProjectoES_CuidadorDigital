<?php

namespace App\Builders;

use App\Models\Equipment;
use App\Services\AvailabilityService;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class EquipmentSearchBuilder
{
    private AvailabilityService $availability;

    private Builder $query;

    private bool $joinedSpecification = false;

    public function __construct(?AvailabilityService $availability = null)
    {
        $this->availability = $availability ?? app(AvailabilityService::class);
        $this->query = Equipment::query()
            ->select('equipment.*')
            ->with(['specification', 'category', 'location']);
    }

    public static function new(?AvailabilityService $availability = null): self
    {
        return new self($availability);
    }

    public function search(?string $term): self
    {
        $term = $term !== null ? trim($term) : '';

        if ($term === '') {
            return $this;
        }

        $like = '%'.$term.'%';

        $this->query->where(function (Builder $q) use ($term, $like): void {
            $q->where('equipment.description', 'like', $like)
                ->orWhereHas('specification', function (Builder $spec) use ($like): void {
                    $spec->where('name', 'like', $like)
                        ->orWhere('brand', 'like', $like)
                        ->orWhere('description', 'like', $like);
                });

            if (ctype_digit($term)) {
                $q->orWhere('equipment.pin', (int) $term);
            } else {
                $q->orWhere('equipment.pin', 'like', $like);
            }
        });

        return $this;
    }

    public function inCategory(?int $categoryId): self
    {
        if ($categoryId === null) {
            return $this;
        }

        $this->query->where('equipment.id_category', $categoryId);

        return $this;
    }

    public function atLocation(?int $locationId): self
    {
        if ($locationId === null) {
            return $this;
        }

        $this->query->where('equipment.id_location', $locationId);

        return $this;
    }

    public function availableBetween(
        CarbonInterface|string|null $from,
        CarbonInterface|string|null $until,
    ): self {
        if ($from === null || $until === null || $from === '' || $until === '') {
            return $this;
        }

        $fromDate = $from instanceof CarbonInterface ? $from : Carbon::parse($from);
        $untilDate = $until instanceof CarbonInterface ? $until : Carbon::parse($until);

        $unavailablePins = $this->availability->unavailablePins($fromDate, $untilDate);

        if ($unavailablePins->isNotEmpty()) {
            $this->query->whereNotIn('equipment.pin', $unavailablePins->all());
        }

        return $this;
    }

    public function sortBy(?string $sort): self
    {
        if ($sort === null || $sort === '') {
            return $this;
        }

        if (! in_array($sort, ['price_asc', 'price_desc', 'name'], true)) {
            return $this;
        }

        if (! $this->joinedSpecification) {
            $this->query->join('specification', 'equipment.cat_code', '=', 'specification.cat_code');
            $this->joinedSpecification = true;
        }

        match ($sort) {
            'price_asc' => $this->query->orderBy('specification.time_price', 'asc'),
            'price_desc' => $this->query->orderBy('specification.time_price', 'desc'),
            'name' => $this->query->orderBy('specification.name', 'asc')->orderBy('specification.brand', 'asc'),
        };

        return $this;
    }

    public function paginate(int $perPage = 12): LengthAwarePaginator
    {
        return $this->query->paginate($perPage);
    }

    public function get(): Collection
    {
        return $this->query->get();
    }

    public function toQuery(): Builder
    {
        return $this->query;
    }
}
