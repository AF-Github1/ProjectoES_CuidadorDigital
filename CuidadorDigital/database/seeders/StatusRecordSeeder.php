<?php

namespace Database\Seeders;

use App\Enums\RentalStatus;
use App\Models\Equipment;
use App\Models\RentalRecord;
use App\Models\StatusRecord;
use Illuminate\Database\Seeder;

class StatusRecordSeeder extends Seeder
{
    public function run(): void
    {
        $today = now()->startOfDay();
        $activeEquipment = Equipment::all();
        $discardedEquipment = Equipment::onlyTrashed()->get();

        if ($activeEquipment->isEmpty()) {
            return;
        }

        // Find PINs actively rented today so open maintenance doesn't conflict with active rentals
        $rentedTodayPins = RentalRecord::query()
            ->whereIn('order_status', RentalStatus::blockingValues())
            ->whereDate('rental_date', '<=', $today->toDateString())
            ->whereDate('max_return_date', '>=', $today->toDateString())
            ->with('equipment')
            ->get()
            ->flatMap(fn (RentalRecord $r) => $r->equipment->pluck('pin'))
            ->unique()
            ->all();

        $freeActive = $activeEquipment->reject(fn (Equipment $e): bool => in_array($e->pin, $rentedTodayPins, true))->values();

        // 1. 6 currently open maintenance/breakdown records on free active units (visible today in dashboard)
        $openReasons = [
            ['manutenção', 'Revisão periódica das 500 horas e substituição de filtros hidráulicos.'],
            ['avaria', 'Fuga no circuito hidráulico do braço principal — aguarda vedantes.'],
            ['inspeção', 'Inspeção periódica obrigatória de segurança e certificação CE.'],
            ['avaria', 'Falha no alternador e painel de arranque elétrico.'],
            ['manutenção', 'Substituição de rastos / pneus e alinhamento de eixo.'],
            ['outro', 'Aguardando calibração de sensores de carga em oficina central.'],
        ];

        foreach ($freeActive->shuffle()->take(6)->values() as $idx => $unit) {
            [$status, $reason] = $openReasons[$idx % count($openReasons)];
            StatusRecord::create([
                'pin' => $unit->pin,
                'status' => $status,
                'start_date' => $today->copy()->subDays(random_int(1, 9)),
                'end_date' => null,
                'reason' => $reason,
            ]);
        }

        // 2. ~10% outlier heavy-wear active units (8–9 units) with 4–5 historical breakdowns/maintenance over 5 years
        $outlierActive = $activeEquipment->shuffle()->take(max(8, (int) round($activeEquipment->count() * 0.10)));
        foreach ($outlierActive as $unit) {
            $incidents = random_int(4, 5);
            for ($k = 0; $k < $incidents; $k++) {
                $start = $today->copy()->subDays(random_int(30, 1750));
                if ($unit->acquired_date && $start->lessThan($unit->acquired_date)) {
                    $start = $unit->acquired_date->copy()->addDays(random_int(15, 120));
                }
                $end = $start->copy()->addDays(random_int(3, 14));
                if ($end->greaterThanOrEqualTo($today)) {
                    $end = $today->copy()->subDays(2);
                }

                StatusRecord::create([
                    'pin' => $unit->pin,
                    'status' => $k % 2 === 0 ? 'avaria' : 'manutenção',
                    'start_date' => $start,
                    'end_date' => $end,
                    'reason' => $k % 2 === 0
                        ? 'Avaria recorrente sob carga intensiva em obra (unidade de elevado desgaste).'
                        : 'Intervenção preventiva reforçada após uso intensivo.',
                ]);
            }
        }

        // 3. Normal historical closed status records across regular active units (~25 records)
        $regularActive = $activeEquipment->diff($outlierActive)->shuffle()->take(25);
        foreach ($regularActive as $unit) {
            $start = $today->copy()->subDays(random_int(25, 1650));
            $end = $start->copy()->addDays(random_int(2, 7));
            $status = ['manutenção', 'inspeção', 'avaria'][random_int(0, 2)];

            StatusRecord::create([
                'pin' => $unit->pin,
                'status' => $status,
                'start_date' => $start,
                'end_date' => $end,
                'reason' => match ($status) {
                    'manutenção' => 'Manutenção programada após época alta de verão.',
                    'inspeção' => 'Inspeção anual de conformidade técnica.',
                    default => 'Reparação pontual de componente desgastado em obra.',
                },
            ]);
        }

        // 4. Historical breakdown/retirement records for discarded (soft-deleted) units BEFORE deleted_at
        foreach ($discardedEquipment as $idx => $unit) {
            $retiredAt = $unit->deleted_at?->copy()->startOfDay() ?? $today->copy()->subMonths(2);
            // Discarded units typically had 2–4 incidents leading up to retirement
            $count = $idx < 3 ? 4 : random_int(2, 3);

            for ($j = 0; $j < $count; $j++) {
                $daysBeforeRetire = $j === 0 ? random_int(5, 25) : random_int(90, 900);
                $end = $retiredAt->copy()->subDays($daysBeforeRetire);
                $start = $end->copy()->subDays(random_int(3, 12));

                StatusRecord::create([
                    'pin' => $unit->pin,
                    'status' => $j === 0 ? 'avaria' : 'manutenção',
                    'start_date' => $start,
                    'end_date' => $end,
                    'reason' => $j === 0
                        ? 'Avaria estrutural grave — reparação economicamente inviável (antecedeu abate da unidade).'
                        : 'Manutenção corretiva durante o ciclo de vida operacional.',
                ]);
            }
        }
    }
}
