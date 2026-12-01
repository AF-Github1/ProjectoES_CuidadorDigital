<?php

namespace App\Support;

use App\Models\Client;
use App\Models\Location;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class RentalDraft
{
    public Client $client;

    public Collection $equipment;

    public CarbonInterface $from;

    public CarbonInterface $until;

    public ?Location $destination;

    public ?string $description;

    public PriceQuote $quote;

    public function __construct(
        Client $client,
        Collection $equipment,
        CarbonInterface $from,
        CarbonInterface $until,
        ?Location $destination,
        ?string $description,
        PriceQuote $quote,
    ) {
        $this->client = $client;
        $this->equipment = $equipment;
        $this->from = $from;
        $this->until = $until;
        $this->destination = $destination;
        $this->description = $description;
        $this->quote = $quote;
    }
}
