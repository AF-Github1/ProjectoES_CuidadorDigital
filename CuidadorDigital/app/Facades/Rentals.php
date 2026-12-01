<?php

namespace App\Facades;

use App\Models\Admin;
use App\Models\Client;
use App\Models\Equipment;
use App\Models\Location;
use App\Models\Order;
use App\Models\Payment;
use App\Models\RentalRecord;
use App\Services\RentalManager;
use App\Support\PaymentData;
use App\Support\PriceQuote;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Facade;

/**
 * @method static PriceQuote quote(Client $client, array $pins, CarbonInterface|string $from, CarbonInterface|string $until, ?Location $destination = null)
 * @method static RentalRecord create(Client $client, array $pins, CarbonInterface|string $from, CarbonInterface|string $until, ?Location $destination = null, ?string $description = null)
 * @method static Payment pay(RentalRecord $rental, PaymentData $paymentData)
 * @method static RentalRecord cancel(RentalRecord $rental, ?Admin $by = null)
 * @method static RentalRecord deliver(RentalRecord $rental, Admin $by)
 * @method static RentalRecord return(RentalRecord $rental, CarbonInterface|string|null $date = null, ?Admin $by = null)
 * @method static PriceQuote quoteExtension(RentalRecord $rental, CarbonInterface|string $newUntil)
 * @method static Order extend(RentalRecord $rental, CarbonInterface|string $newUntil, PaymentData $paymentData)
 * @method static Order requestSupport(RentalRecord $rental, string $description, int $technicians = 1, string $supportType = 'avaria')
 * @method static RentalRecord forceUpdate(RentalRecord $rental, array $changes, string $reason, Admin $by)
 * @method static Client updateClient(Client $client, array $changes, Admin $by)
 * @method static Order resolveOrder(Order $order, string $status, Admin $by, ?array $technicianIds = null)
 * @method static bool isAvailable(Equipment $equipment, CarbonInterface|string $from, CarbonInterface|string $until, ?int $ignoreRecordId = null)
 *
 * @see RentalManager
 */
class Rentals extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return RentalManager::class;
    }
}
