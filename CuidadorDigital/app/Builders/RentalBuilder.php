<?php

namespace App\Builders;

use App\Exceptions\EquipmentUnavailable;
use App\Models\Client;
use App\Models\Equipment;
use App\Models\Location;
use App\Services\AvailabilityService;
use App\Services\PricingCalculator;
use App\Support\RentalDraft;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use InvalidArgumentException;

class RentalBuilder
{
    private AvailabilityService $availability;

    private PricingCalculator $pricing;

    private ?Client $client = null;

    private Collection $equipment;

    private ?CarbonInterface $from = null;

    private ?CarbonInterface $until = null;

    private ?Location $destination = null;

    private ?string $description = null;

    public function __construct(
        ?AvailabilityService $availability = null,
        ?PricingCalculator $pricing = null,
    ) {
        $this->availability = $availability ?? app(AvailabilityService::class);
        $this->pricing = $pricing ?? app(PricingCalculator::class);
        $this->equipment = collect();
    }

    public static function new(
        ?AvailabilityService $availability = null,
        ?PricingCalculator $pricing = null,
    ): self {
        return new self($availability, $pricing);
    }

    // Padrão Builder: cada método configura uma parte do aluguer e devolve $this
    public function forClient(Client $client): self
    {
        $this->client = $client;

        return $this;
    }

    public function addEquipment(Equipment $equipment): self
    {
        $this->equipment = $this->equipment->keyBy('pin')->put($equipment->pin, $equipment)->values();

        return $this;
    }

    public function withEquipment(iterable $equipment): self
    {
        $items = $this->equipment->keyBy('pin');

        foreach ($equipment as $unit) {
            $items->put($unit->pin, $unit);
        }

        $this->equipment = $items->values();

        return $this;
    }

    public function from(CarbonInterface|string $date): self
    {
        $this->from = $date instanceof CarbonInterface ? $date->copy() : Carbon::parse($date);

        return $this;
    }

    public function until(CarbonInterface|string $date): self
    {
        $this->until = $date instanceof CarbonInterface ? $date->copy() : Carbon::parse($date);

        return $this;
    }

    public function deliverTo(?Location $location): self
    {
        $this->destination = $location;

        return $this;
    }

    public function withDescription(?string $description): self
    {
        $this->description = $description;

        return $this;
    }

    public function build(): RentalDraft
    {
        if ($this->client === null) {
            throw new InvalidArgumentException('O cliente é obrigatório para criar um aluguer.');
        }

        if ($this->equipment->isEmpty()) {
            throw new InvalidArgumentException('Selecione pelo menos um equipamento para o aluguer.');
        }

        if ($this->from === null || $this->until === null) {
            throw new InvalidArgumentException('As datas de início e devolução são obrigatórias.');
        }

        $from = $this->from->copy()->startOfDay();
        $until = $this->until->copy()->startOfDay();

        if ($from->lessThan(now()->startOfDay())) {
            throw new InvalidArgumentException('A data de início do aluguer não pode ser anterior a hoje.');
        }

        if ($until->lessThan($from)) {
            throw new InvalidArgumentException('A data de devolução deve ser igual ou posterior à data de início.');
        }

        if ($this->destination !== null) {
            $isOwnedWorksite = $this->destination->type === 'worksite'
                && (int) $this->destination->id_user === (int) $this->client->id_user;

            if (! $isOwnedWorksite) {
                throw new InvalidArgumentException('O local de entrega deve ser uma obra pertencente ao cliente.');
            }
        }

        $unavailablePins = [];
        foreach ($this->equipment as $unit) {
            if (! $this->availability->isAvailable($unit, $from, $until)) {
                $unavailablePins[] = (int) $unit->pin;
            }
        }

        if ($unavailablePins !== []) {
            throw new EquipmentUnavailable($unavailablePins);
        }

        $this->equipment->each(fn (Equipment $unit) => $unit->loadMissing(['specification', 'location']));

        $quote = $this->pricing->quote($this->equipment, $from, $until, $this->destination);

        return new RentalDraft(
            client: $this->client,
            equipment: $this->equipment,
            from: $from,
            until: $until,
            destination: $this->destination,
            description: $this->description,
            quote: $quote,
        );
    }
}
