<?php

namespace Database\Seeders;

use App\Enums\AdminPermission;
use App\Enums\RentalStatus;
use App\Models\Admin;
use App\Models\Order;
use App\Models\Payment;
use App\Models\RentalRecord;
use App\Models\Technician;
use Illuminate\Database\Seeder;

class OrderSeeder extends Seeder
{
    public function run(): void
    {
        $technicians = Technician::available()->get();
        if ($technicians->isEmpty()) {
            return;
        }

        $operationalAdmins = Admin::whereIn('permission', [
            AdminPermission::Full->value,
            AdminPermission::Partial->value,
        ])->get();
        $partialAdmin = $operationalAdmins->firstWhere('email', 'partial@partial.com') ?? $operationalAdmins->first();
        $otherAdmin = $operationalAdmins->firstWhere('email', 'sofia.pacheco@alugueres-acores.pt') ?? $operationalAdmins->last();

        $activeRentals = RentalRecord::with(['client', 'equipment.specification'])
            ->whereIn('order_status', [RentalStatus::Active->value, RentalStatus::Reserved->value])
            ->orderByDesc('id_record')
            ->get();

        $historicalRentals = RentalRecord::with(['client', 'equipment.specification'])
            ->where('order_status', RentalStatus::Returned->value)
            ->inRandomOrder()
            ->take(42)
            ->get();

        // 1. Seed 10 currently PENDING orders (7 support + 3 extension) for a lively admin ticket queue
        $pendingPool = $activeRentals->take(10)->values();
        foreach ($pendingPool as $idx => $rental) {
            $isSupport = $idx < 7;
            $isOutlier = $idx === 0; // Outlier: major emergency breakdown requesting 3 technicians

            if ($isSupport) {
                $techReq = $isOutlier ? min(3, $technicians->count()) : random_int(1, 2);
                $order = Order::create([
                    'user' => $rental->id_user,
                    'technician' => null,
                    'price' => 0.00,
                    'id_record' => $rental->id_record,
                    'type' => 'support',
                    'support_type' => $isOutlier ? 'avaria' : ['avaria', 'manutencao', 'operacao', 'outro'][$idx % 4],
                    'status' => 'pending',
                    'description' => $isOutlier
                        ? 'URGENTE: Paragem total de maquinaria pesada em frente de obra crítica — equipa completa necessária.'
                        : 'Pedido de assistência técnica em obra a aguardar atribuição de equipa.',
                    'requested_return_date' => null,
                    'technicians_requested' => $techReq,
                    'created_at' => now()->subHours(random_int(2, 72)),
                    'updated_at' => now()->subHours(random_int(1, 24)),
                ]);
            } else {
                $extraDays = $idx === 9 ? 14 : random_int(3, 6); // outlier long extension
                $dailyRate = max(80.0, (float) $rental->equipment->sum(fn ($u): float => (float) ($u->specification?->time_price ?? 90.0)));
                $delta = round($extraDays * $dailyRate, 2);

                $order = Order::create([
                    'user' => $rental->id_user,
                    'technician' => null,
                    'price' => $delta,
                    'id_record' => $rental->id_record,
                    'type' => 'extension',
                    'support_type' => null,
                    'status' => 'pending',
                    'description' => "Pedido de prolongamento do contrato por mais {$extraDays} dias devido a extensão da empreitada.",
                    'requested_return_date' => $rental->max_return_date->copy()->addDays($extraDays)->toDateString(),
                    'technicians_requested' => 1,
                    'created_at' => now()->subHours(random_int(4, 96)),
                    'updated_at' => now()->subHours(random_int(1, 24)),
                ]);
            }

            // Realistic admin ticket claims: 5 unclaimed, 2 claimed by partial, 2 by colleague, 1 expired (>7d)
            if ($idx === 1 || $idx === 7) {
                $order->update([
                    'claimed_by_admin_id' => $partialAdmin?->id_admin,
                    'claimed_at' => now()->subDays(random_int(1, 2)),
                ]);
            } elseif ($idx === 2 || $idx === 8) {
                $order->update([
                    'claimed_by_admin_id' => $otherAdmin?->id_admin,
                    'claimed_at' => now()->subDays(random_int(1, 3)),
                ]);
            } elseif ($idx === 3) {
                $order->update([
                    'claimed_by_admin_id' => $otherAdmin?->id_admin,
                    'claimed_at' => now()->subDays(10), // expired claim (>7d)
                ]);
            }
        }

        // 2. Seed 42 historical orders across the 5-year window (~10% outliers)
        foreach ($historicalRentals as $idx => $rental) {
            $isSupport = $idx < 28;
            $isOutlier = $idx % 10 === 0;
            $eventDate = $rental->rental_date->copy()->addDays(1);

            if ($isSupport) {
                $techCount = $isOutlier
                    ? min(3, $technicians->count())
                    : min(random_int(1, 2), $technicians->count());
                $assigned = $technicians->random($techCount);
                $lead = $assigned->first();

                $order = Order::create([
                    'user' => $rental->id_user,
                    'technician' => $lead->id_technician,
                    'price' => 0.00,
                    'id_record' => $rental->id_record,
                    'type' => 'support',
                    'support_type' => $isOutlier ? 'avaria' : ['avaria', 'manutencao', 'operacao', 'outro'][$idx % 4],
                    'status' => $idx % 11 === 0 ? 'rejected' : 'completed',
                    'description' => $isOutlier
                        ? 'Intervenção técnica complexa em obra com mobilização de equipa alargada.'
                        : 'Assistência técnica concluída no local da obra.',
                    'requested_return_date' => null,
                    'technicians_requested' => $techCount,
                    'created_at' => $eventDate,
                    'updated_at' => $eventDate->copy()->addDay(),
                ]);

                $order->technicians()->attach($assigned->pluck('id_technician')->all());
            } else {
                $extraDays = $isOutlier ? random_int(14, 21) : random_int(2, 6);
                $dailyRate = max(90.0, (float) $rental->equipment->sum(fn ($u): float => (float) ($u->specification?->time_price ?? 100.0)));
                $delta = round($extraDays * $dailyRate, 2);
                $newReturn = $rental->max_return_date->copy()->addDays($extraDays);

                $order = Order::create([
                    'user' => $rental->id_user,
                    'technician' => null,
                    'price' => $delta,
                    'id_record' => $rental->id_record,
                    'type' => 'extension',
                    'support_type' => null,
                    'status' => 'approved',
                    'description' => $isOutlier
                        ? "Prolongamento extraordinário de obra por {$extraDays} dias."
                        : "Extensão do aluguer por mais {$extraDays} dias.",
                    'requested_return_date' => $newReturn->toDateString(),
                    'technicians_requested' => 1,
                    'created_at' => $eventDate,
                    'updated_at' => $eventDate->copy()->addHours(6),
                ]);

                Payment::create([
                    'id_record' => $rental->id_record,
                    'id_order' => $order->id,
                    'amount' => $delta,
                    'method' => 'card',
                    'card_holder' => $rental->client->name,
                    'card_last4' => (string) random_int(1000, 9999),
                    'paid_at' => $eventDate->copy()->addHours(4),
                ]);
            }
        }
    }
}
