<?php

namespace App\Services;

use App\Builders\RentalBuilder;
use App\Commands\CancelRentalCommand;
use App\Commands\CommandInvoker;
use App\Commands\CreateRentalCommand;
use App\Commands\DeliverRentalCommand;
use App\Commands\ExtendRentalCommand;
use App\Commands\ForceUpdateRentalCommand;
use App\Commands\PayRentalCommand;
use App\Commands\RequestSupportCommand;
use App\Commands\ResolveOrderCommand;
use App\Commands\ReturnRentalCommand;
use App\Commands\UpdateClientProfileCommand;
use App\Models\Admin;
use App\Models\Client;
use App\Models\Equipment;
use App\Models\Location;
use App\Models\Order;
use App\Models\Payment;
use App\Models\RentalRecord;
use App\Support\PaymentData;
use App\Support\PriceQuote;
use App\Support\RentalDraft;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use InvalidArgumentException;

class RentalManager
{
    public function __construct(
        private CommandInvoker $invoker,
        private AvailabilityService $availability,
        private PricingCalculator $pricing,
    ) {}

    public function quote(
        Client $client,
        array $pins,
        CarbonInterface|string $from,
        CarbonInterface|string $until,
        ?Location $destination = null,
    ): PriceQuote {
        return $this->buildDraft($client, $pins, $from, $until, $destination, null)->quote;
    }

    public function create(
        Client $client,
        array $pins,
        CarbonInterface|string $from,
        CarbonInterface|string $until,
        ?Location $destination = null,
        ?string $description = null,
    ): RentalRecord {
        $draft = $this->buildDraft($client, $pins, $from, $until, $destination, $description);

        return $this->invoker->run(new CreateRentalCommand($draft));
    }

    public function pay(RentalRecord $rental, PaymentData $paymentData): Payment
    {
        return $this->invoker->run(
            new PayRentalCommand($rental, $paymentData, $this->availability)
        );
    }

    public function cancel(RentalRecord $rental, ?Admin $by = null): RentalRecord
    {
        return $this->invoker->run(new CancelRentalCommand($rental), $by);
    }

    public function deliver(RentalRecord $rental, Admin $by): RentalRecord
    {
        return $this->invoker->run(new DeliverRentalCommand($rental), $by);
    }

    public function return(
        RentalRecord $rental,
        CarbonInterface|string|null $date = null,
        ?Admin $by = null,
    ): RentalRecord {
        $returnDate = match (true) {
            $date === null => now(),
            $date instanceof CarbonInterface => $date,
            default => Carbon::parse($date),
        };

        return $this->invoker->run(new ReturnRentalCommand($rental, $returnDate), $by);
    }

    public function quoteExtension(RentalRecord $rental, CarbonInterface|string $newUntil): PriceQuote
    {
        $target = $newUntil instanceof CarbonInterface ? $newUntil : Carbon::parse($newUntil);

        return $this->pricing->extensionQuote($rental, $target);
    }

    public function extend(
        RentalRecord $rental,
        CarbonInterface|string $newUntil,
        PaymentData $paymentData,
    ): Order {
        $target = $newUntil instanceof CarbonInterface ? $newUntil : Carbon::parse($newUntil);

        return $this->invoker->run(
            new ExtendRentalCommand($rental, $target, $paymentData, $this->availability, $this->pricing)
        );
    }

    public function requestSupport(
        RentalRecord $rental,
        string $description,
        int $technicians = 1,
        string $supportType = 'avaria',
    ): Order {
        return $this->invoker->run(
            new RequestSupportCommand($rental, $description, $technicians, $supportType)
        );
    }

    public function forceUpdate(
        RentalRecord $rental,
        array $changes,
        string $reason,
        Admin $by,
    ): RentalRecord {
        return $this->invoker->run(
            new ForceUpdateRentalCommand($rental, $changes, $reason),
            $by
        );
    }

    public function updateClient(Client $client, array $changes, Admin $by): Client
    {
        return $this->invoker->run(
            new UpdateClientProfileCommand($client, $changes),
            $by
        );
    }

    public function resolveOrder(
        Order $order,
        string $status,
        Admin $by,
        ?array $technicianIds = null,
    ): Order {
        return $this->invoker->run(
            new ResolveOrderCommand($order, $status, $technicianIds),
            $by
        );
    }

    public function isAvailable(
        Equipment $equipment,
        CarbonInterface|string $from,
        CarbonInterface|string $until,
        ?int $ignoreRecordId = null,
    ): bool {
        $fromDate = $from instanceof CarbonInterface ? $from : Carbon::parse($from);
        $untilDate = $until instanceof CarbonInterface ? $until : Carbon::parse($until);

        return $this->availability->isAvailable($equipment, $fromDate, $untilDate, $ignoreRecordId);
    }

    private function buildDraft(
        Client $client,
        array $pins,
        CarbonInterface|string $from,
        CarbonInterface|string $until,
        ?Location $destination,
        ?string $description,
    ): RentalDraft {
        $uniquePins = array_values(array_unique(array_map('intval', $pins)));

        $equipment = Equipment::with(['specification', 'location'])
            ->whereIn('pin', $uniquePins)
            ->get();

        if ($uniquePins !== [] && $equipment->count() !== count($uniquePins)) {
            throw new InvalidArgumentException('Um ou mais equipamentos selecionados não existem.');
        }

        return RentalBuilder::new($this->availability, $this->pricing)
            ->forClient($client)
            ->withEquipment($equipment)
            ->from($from)
            ->until($until)
            ->deliverTo($destination)
            ->withDescription($description)
            ->build();
    }
}
