<?php

namespace Database\Seeders;

use App\Enums\RentalStatus;
use App\Models\Client;
use App\Models\Equipment;
use App\Models\Payment;
use App\Models\RentalRecord;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class RentalRecordSeeder extends Seeder
{
    public function run(): void
    {
        $clients = Client::with('worksites')->get();
        $equipment = Equipment::with('specification')->get();

        if ($clients->isEmpty() || $equipment->isEmpty()) {
            return;
        }

        $demoClient = $clients->firstWhere('email', 'cliente@demo.pt') ?? $clients->first();
        $otherClients = $clients->reject(fn (Client $c) => $c->id_user === $demoClient->id_user)->values();
        if ($otherClients->isEmpty()) {
            $otherClients = $clients;
        }

        $today = now()->startOfDay();

        // 1. Guarantee cliente@demo.pt has 13 rentals across 13 distinct months
        //    (11 returned across past months, 1 active now, 1 reserved in the future)
        $demoEquipment = $equipment->take(4)->values();
        $demoWorksites = $demoClient->worksites;

        for ($monthsAgo = 13; $monthsAgo >= 3; $monthsAgo--) {
            $item = $demoEquipment[$monthsAgo % $demoEquipment->count()];
            $start = $today->copy()->subMonths($monthsAgo)->startOfMonth()->addDays(3);
            $duration = random_int(3, 8);
            $maxReturn = $start->copy()->addDays($duration - 1);
            $price = round($duration * (float) $item->specification->time_price, 2);

            $rental = RentalRecord::create([
                'id_user' => $demoClient->id_user,
                'id_location' => $demoWorksites->isNotEmpty() ? $demoWorksites->random()->id_location : null,
                'order_status' => RentalStatus::Returned->value,
                'rental_date' => $start->toDateString(),
                'return_date' => $maxReturn->toDateString(),
                'max_return_date' => $maxReturn->toDateString(),
                'price' => $price,
                'description' => 'Aluguer concluído em obra.',
                'created_at' => $start->copy()->subDays(2),
                'updated_at' => $maxReturn->copy(),
            ]);

            $rental->equipment()->attach([$item->pin]);

            Payment::create([
                'id_record' => $rental->id_record,
                'id_order' => null,
                'amount' => $price,
                'method' => 'card',
                'card_holder' => $demoClient->name,
                'card_last4' => '4242',
                'paid_at' => $start->copy()->subDay(),
            ]);
        }

        // Demo client: 1 active rental now
        $activeItem = $demoEquipment[0];
        $activeStart = $today->copy()->subDays(2);
        $activeEnd = $today->copy()->addDays(5);
        $activeDays = (int) $activeStart->diffInDays($activeEnd) + 1;
        $activePrice = round($activeDays * (float) $activeItem->specification->time_price, 2);

        $activeRental = RentalRecord::create([
            'id_user' => $demoClient->id_user,
            'id_location' => $demoWorksites->isNotEmpty() ? $demoWorksites->first()->id_location : null,
            'order_status' => RentalStatus::Active->value,
            'rental_date' => $activeStart->toDateString(),
            'return_date' => null,
            'max_return_date' => $activeEnd->toDateString(),
            'price' => $activePrice,
            'description' => 'Aluguer ativo em curso.',
            'created_at' => $activeStart->copy()->subDays(3),
            'updated_at' => $activeStart->copy(),
        ]);
        $activeRental->equipment()->attach([$activeItem->pin]);
        Payment::create([
            'id_record' => $activeRental->id_record,
            'id_order' => null,
            'amount' => $activePrice,
            'method' => 'card',
            'card_holder' => $demoClient->name,
            'card_last4' => '4242',
            'paid_at' => $activeStart->copy()->subDays(2),
        ]);

        // Demo client: 1 reserved rental in the near future
        $futureItem = $demoEquipment[1];
        $futureStart = $today->copy()->addDays(10);
        $futureEnd = $futureStart->copy()->addDays(4);
        $futureDays = (int) $futureStart->diffInDays($futureEnd) + 1;
        $futurePrice = round($futureDays * (float) $futureItem->specification->time_price, 2);

        $futureRental = RentalRecord::create([
            'id_user' => $demoClient->id_user,
            'id_location' => $demoWorksites->isNotEmpty() ? $demoWorksites->last()->id_location : null,
            'order_status' => RentalStatus::Reserved->value,
            'rental_date' => $futureStart->toDateString(),
            'return_date' => null,
            'max_return_date' => $futureEnd->toDateString(),
            'price' => $futurePrice,
            'description' => 'Reserva confirmada para próxima fase da obra.',
            'created_at' => $today->copy()->subDay(),
            'updated_at' => $today->copy()->subDay(),
        ]);
        $futureRental->equipment()->attach([$futureItem->pin]);
        Payment::create([
            'id_record' => $futureRental->id_record,
            'id_order' => null,
            'amount' => $futurePrice,
            'method' => 'card',
            'card_holder' => $demoClient->name,
            'card_last4' => '4242',
            'paid_at' => $today->copy()->subDay(),
        ]);

        // 2. Walk the 14-month timeline for the remaining equipment units (non-overlapping per unit)
        $remainingEquipment = $equipment->slice(4)->values();

        foreach ($remainingEquipment as $index => $item) {
            $cursor = $today->copy()->subMonths(14)->addDays(random_int(0, 35));
            $horizon = $today->copy()->addDays(25);
            $dailyPrice = (float) $item->specification->time_price;

            // Create 3 to 5 non-overlapping rentals across the 14-month window
            $slots = random_int(3, 5);
            for ($slot = 0; $slot < $slots; $slot++) {
                if ($cursor->greaterThan($horizon)) {
                    break;
                }

                $duration = random_int(3, 10);
                $start = $cursor->copy();
                $end = $start->copy()->addDays($duration - 1);

                $client = $otherClients->random();
                $worksiteId = $client->worksites->isNotEmpty() ? $client->worksites->random()->id_location : null;
                $price = round($duration * $dailyPrice, 2);

                [$status, $returnDate] = $this->resolveStatusForRange($start, $end, $today, $index + $slot);

                $rental = RentalRecord::create([
                    'id_user' => $client->id_user,
                    'id_location' => $worksiteId,
                    'order_status' => $status->value,
                    'rental_date' => $start->toDateString(),
                    'return_date' => $returnDate?->toDateString(),
                    'max_return_date' => $end->toDateString(),
                    'price' => $price,
                    'description' => 'Aluguer de equipamento para obra.',
                    'created_at' => $start->copy()->subDays(2),
                    'updated_at' => ($returnDate ?? $start)->copy(),
                ]);

                $rental->equipment()->attach([$item->pin]);

                if (in_array($status, [RentalStatus::Reserved, RentalStatus::Active, RentalStatus::Returned], true)) {
                    Payment::create([
                        'id_record' => $rental->id_record,
                        'id_order' => null,
                        'amount' => $price,
                        'method' => 'card',
                        'card_holder' => $client->name,
                        'card_last4' => '4242',
                        'paid_at' => $start->copy()->subDay(),
                    ]);
                }

                // Advance cursor past this rental with a realistic gap so periods never overlap
                $cursor = $end->copy()->addDays(random_int(45, 95));
            }
        }
    }

    /**
     * @return array{0: RentalStatus, 1: ?Carbon}
     */
    private function resolveStatusForRange(Carbon $start, Carbon $end, Carbon $today, int $seed): array
    {
        if ($end->lessThan($today)) {
            if ($seed % 17 === 0) {
                return [RentalStatus::Cancelled, null];
            }

            return [RentalStatus::Returned, $end->copy()];
        }

        if ($start->lessThanOrEqualTo($today) && $end->greaterThanOrEqualTo($today)) {
            return [RentalStatus::Active, null];
        }

        if ($seed % 5 === 0) {
            return [RentalStatus::PendingPayment, null];
        }

        if ($seed % 9 === 0) {
            return [RentalStatus::Cancelled, null];
        }

        return [RentalStatus::Reserved, null];
    }
}
