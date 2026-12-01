<?php

namespace Database\Seeders;

use App\Enums\RentalStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Models\RentalRecord;
use App\Models\Technician;
use Illuminate\Database\Seeder;

class OrderSeeder extends Seeder
{
    public function run(): void
    {
        $rentals = RentalRecord::with(['client', 'equipment.specification'])
            ->whereIn('order_status', [RentalStatus::Active->value, RentalStatus::Returned->value, RentalStatus::Reserved->value])
            ->inRandomOrder()
            ->take(12)
            ->get();

        $technicians = Technician::available()->get();

        if ($rentals->isEmpty() || $technicians->isEmpty()) {
            return;
        }

        // 8 technical support orders (price = 0, 1–3 technicians attached)
        foreach ($rentals->take(8) as $rental) {
            $count = min(random_int(1, 3), $technicians->count());
            $assigned = $technicians->random($count);
            $lead = $assigned->first();

            $order = Order::create([
                'user' => $rental->id_user,
                'technician' => $lead->id_technician,
                'price' => 0.00,
                'id_record' => $rental->id_record,
                'type' => 'support',
                'support_type' => fake('pt_PT')->randomElement(['avaria', 'manutencao', 'operacao', 'outro']),
                'status' => $rental->order_status === RentalStatus::Returned ? 'completed' : 'approved',
                'description' => 'Assistência técnica no local da obra.',
                'requested_return_date' => null,
                'technicians_requested' => $count,
            ]);

            $order->technicians()->attach($assigned->pluck('id_technician')->all());
        }

        // 4 extension orders (delta price, requested_return_date)
        foreach ($rentals->slice(8, 4) as $rental) {
            $extraDays = random_int(2, 5);
            $dailyRate = $rental->equipment->sum(fn ($item): float => (float) ($item->specification?->time_price ?? 100));
            $delta = round($extraDays * max($dailyRate, 100), 2);
            $newReturn = $rental->max_return_date->copy()->addDays($extraDays);

            $order = Order::create([
                'user' => $rental->id_user,
                'technician' => null,
                'price' => $delta,
                'id_record' => $rental->id_record,
                'type' => 'extension',
                'support_type' => null,
                'status' => 'approved',
                'description' => "Extensão do aluguer por mais {$extraDays} dias.",
                'requested_return_date' => $newReturn->toDateString(),
                'technicians_requested' => 1,
            ]);

            Payment::create([
                'id_record' => $rental->id_record,
                'id_order' => $order->id,
                'amount' => $delta,
                'method' => 'card',
                'card_holder' => $rental->client->name,
                'card_last4' => '4242',
                'paid_at' => now()->subDays(random_int(1, 30)),
            ]);
        }
    }
}
