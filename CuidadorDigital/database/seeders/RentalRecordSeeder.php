<?php

namespace Database\Seeders;

use App\Enums\AdminPermission;
use App\Enums\RentalStatus;
use App\Models\Admin;
use App\Models\Client;
use App\Models\Equipment;
use App\Models\Payment;
use App\Models\RentalRecord;
use App\Services\PricingCalculator;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;

class RentalRecordSeeder extends Seeder
{
    /**
     * Monthly seasonal demand multipliers based on European Rental Association (ERA)
     * and American Rental Association (ARA) / United Rentals construction equipment
     * utilization patterns: May–Oct peak (Jun–Sep highest), Apr/Oct shoulders,
     * Dec–Feb winter trough. Mean across 12 months = 1.00 (stationary long-term profit).
     *
     * @var array<int, float>
     */
    private const SEASONAL_WEIGHTS = [
        1 => 0.58,
        2 => 0.65,
        3 => 0.84,
        4 => 1.02,
        5 => 1.18,
        6 => 1.32,
        7 => 1.38,
        8 => 1.30,
        9 => 1.34,
        10 => 1.14,
        11 => 0.78,
        12 => 0.47,
    ];

    /**
     * Stationary year-to-year variance multipliers (5 years, mean = 1.00, no monotonic drift).
     *
     * @var array<int, float>
     */
    private const YEAR_FACTORS = [
        0 => 0.97, // Current trailing 12 months
        1 => 1.04, // 1–2 years ago
        2 => 0.95, // 2–3 years ago
        3 => 1.05, // 3–4 years ago
        4 => 0.99, // 4–5 years ago
    ];

    /** @var array<int, list<array{0: string, 1: string}>> */
    private array $busyRanges = [];

    private PricingCalculator $pricing;

    public function run(): void
    {
        $this->pricing = app(PricingCalculator::class);

        $clients = Client::with('worksites')->get();
        $allEquipment = Equipment::withTrashed()->with(['specification', 'category'])->get();
        $activeEquipment = $allEquipment->filter(fn (Equipment $e): bool => ! $e->trashed())->values();
        $discardedEquipment = $allEquipment->filter(fn (Equipment $e): bool => $e->trashed())->values();
        $operationalAdmins = Admin::whereIn('permission', [
            AdminPermission::Full->value,
            AdminPermission::Partial->value,
        ])->get();

        if ($clients->isEmpty() || $activeEquipment->isEmpty()) {
            return;
        }

        $today = now()->startOfDay();
        $demoClient = $clients->firstWhere('email', 'client@client.com') ?? $clients->first();
        $weightedPool = $this->buildParetoClientPool($clients);

        // 1. Guarantee client@client.com has rich history across 14 months (including 1 discarded unit),
        //    plus 1 active now, 1 reserved future, and 1 overdue rental.
        $this->seedDemoClientRentals($demoClient, $activeEquipment, $discardedEquipment, $today);

        // 2. Seed 5 full years (60 months) of stationary-mean, ERA/ARA-seasonal rentals
        //    with ~10% clear outliers (megaproject multi-machine contracts & 1-day emergencies)
        //    and realistic historical usage on soft-deleted/discarded equipment prior to retirement.
        $winterFriendlyCategories = ['Baterias e Energia', 'Geradores', 'Betoneiras e Ferramentas'];

        for ($monthsAgo = 59; $monthsAgo >= 0; $monthsAgo--) {
            $monthStart = $today->copy()->startOfMonth()->subMonthsNoOverflow($monthsAgo);
            $monthEnd = $monthsAgo === 0
                ? $today->copy()->subDays(2)
                : $monthStart->copy()->endOfMonth()->startOfDay();

            if ($monthEnd->lessThan($monthStart)) {
                continue;
            }

            $monthNum = (int) $monthStart->month;
            $yearBucket = min(4, intdiv($monthsAgo, 12));
            $seasonal = self::SEASONAL_WEIGHTS[$monthNum] ?? 1.0;
            $yearFactor = self::YEAR_FACTORS[$yearBucket] ?? 1.0;
            $noise = random_int(88, 112) / 100.0;

            // Target ~9.5 rentals/month average (~570 over 5 years), swinging from ~4–5 in Dec to ~13–15 in Jul
            $targetCount = max(3, (int) round(9.5 * $seasonal * $yearFactor * $noise));
            $isWinter = in_array($monthNum, [12, 1, 2], true);

            for ($r = 0; $r < $targetCount; $r++) {
                $maxDayOffset = max(0, (int) $monthStart->diffInDays($monthEnd));
                $start = $monthStart->copy()->addDays($maxDayOffset > 0 ? random_int(0, $maxDayOffset) : 0);

                // ~10% clear outliers: 6% mega-project multi-unit long contracts, 4% 1-day urgent bursts
                $roll = random_int(1, 100);
                $isMegaOutlier = $roll <= 6;
                $isUrgentOutlier = $roll > 6 && $roll <= 10;

                if ($isMegaOutlier) {
                    // Mega-contractor multi-machine contract (3–5 machines, 22–42 days)
                    $client = $this->pickMegaClient($clients);
                    $unitCount = random_int(3, 5);
                    $duration = random_int(22, 42);
                    $description = 'Contrato de empreitada de grande porte (múltiplos equipamentos — obra de longa duração).';
                } elseif ($isUrgentOutlier) {
                    $client = $weightedPool[array_rand($weightedPool)];
                    $unitCount = 1;
                    $duration = 1;
                    $description = 'Aluguer expresso de 1 dia para intervenção urgente em obra.';
                } else {
                    $client = $weightedPool[array_rand($weightedPool)];
                    $unitCount = random_int(1, 100) <= 22 ? 2 : 1;
                    $duration = random_int(3, 12);
                    $description = $isWinter
                        ? 'Aluguer sazonal de inverno (apoio energético / obra interior).'
                        : 'Aluguer de equipamento para execução de obra.';
                }

                $end = $start->copy()->addDays($duration - 1);

                // Ensure historical months finish cleanly before today so overdue counts stay controlled
                if ($monthsAgo > 0 && $end->greaterThanOrEqualTo($today)) {
                    $end = $today->copy()->subDays(random_int(1, 5));
                    if ($end->lessThan($start)) {
                        continue;
                    }
                    $duration = (int) $start->diffInDays($end) + 1;
                }

                // Prefer including discarded equipment when this rental falls before their retirement date
                $preferDiscarded = $discardedEquipment->isNotEmpty() && random_int(1, 100) <= 22;
                $units = $this->pickAvailableUnits(
                    $allEquipment,
                    $start,
                    $end,
                    $unitCount,
                    $preferDiscarded,
                    $isWinter ? $winterFriendlyCategories : []
                );

                if ($units->isEmpty()) {
                    continue;
                }

                // ~7% historical cancellations, remainder returned (with occasional slight early return)
                if ($end->lessThan($today)) {
                    if (random_int(1, 100) <= 7) {
                        $status = RentalStatus::Cancelled;
                        $returnDate = null;
                    } else {
                        $status = RentalStatus::Returned;
                        $earlyDays = ($duration >= 5 && random_int(1, 100) <= 20) ? random_int(1, 2) : 0;
                        $returnDate = $end->copy()->subDays($earlyDays);
                    }
                } else {
                    $status = RentalStatus::Active;
                    $returnDate = null;
                }

                $this->createRentalWithPayment(
                    $client,
                    $units,
                    $start,
                    $end,
                    $status,
                    $returnDate,
                    $description
                );
            }
        }

        // 3. Seed healthy operational queue right now:
        //    - 8 overdue active rentals (mix of unclaimed, claimed by admins, 1 expired claim > 7d)
        //    - 8 current active rentals (not overdue)
        //    - 7 upcoming reserved rentals
        //    - 5 pending-payment rentals
        $this->seedCurrentOperationalRentals($weightedPool, $activeEquipment, $operationalAdmins, $today);
    }

    private function seedDemoClientRentals(
        Client $demoClient,
        Collection $activeEquipment,
        Collection $discardedEquipment,
        Carbon $today,
    ): void {
        $demoUnits = $activeEquipment->take(4)->values();

        // 13 past monthly rentals across the last 14 months (using 1 recently discarded unit too!)
        $recentlyDiscarded = $discardedEquipment
            ->sortByDesc(fn (Equipment $e): int => $e->deleted_at?->getTimestamp() ?? 0)
            ->first();

        for ($monthsAgo = 14; $monthsAgo >= 2; $monthsAgo--) {
            $start = $today->copy()->subMonthsNoOverflow($monthsAgo)->startOfMonth()->addDays(4);
            $duration = random_int(4, 9);
            $end = $start->copy()->addDays($duration - 1);

            $unit = ($monthsAgo === 5 && $recentlyDiscarded && $recentlyDiscarded->deleted_at?->greaterThan($end))
                ? $recentlyDiscarded
                : $demoUnits[$monthsAgo % $demoUnits->count()];

            if (! $this->isUnitFree($unit, $start, $end)) {
                continue;
            }

            $this->createRentalWithPayment(
                $demoClient,
                collect([$unit]),
                $start,
                $end,
                RentalStatus::Returned,
                $end->copy(),
                'Aluguer concluído em obra.'
            );
        }

        // Demo client: 1 active rental now
        $activeUnit = $demoUnits[0];
        $activeStart = $today->copy()->subDays(2);
        $activeEnd = $today->copy()->addDays(5);
        if ($this->isUnitFree($activeUnit, $activeStart, $activeEnd)) {
            $this->createRentalWithPayment(
                $demoClient,
                collect([$activeUnit]),
                $activeStart,
                $activeEnd,
                RentalStatus::Active,
                null,
                'Aluguer ativo em curso.'
            );
        }

        // Demo client: 1 upcoming reserved rental
        $futureUnit = $demoUnits[1];
        $futureStart = $today->copy()->addDays(10);
        $futureEnd = $futureStart->copy()->addDays(4);
        if ($this->isUnitFree($futureUnit, $futureStart, $futureEnd)) {
            $this->createRentalWithPayment(
                $demoClient,
                collect([$futureUnit]),
                $futureStart,
                $futureEnd,
                RentalStatus::Reserved,
                null,
                'Reserva confirmada para próxima fase da obra.'
            );
        }

        // Demo client: 1 pending payment rental so client dashboard CTA is visible
        $pendingUnit = $demoUnits[2];
        $pendingStart = $today->copy()->addDays(14);
        $pendingEnd = $pendingStart->copy()->addDays(3);
        if ($this->isUnitFree($pendingUnit, $pendingStart, $pendingEnd)) {
            $this->createRentalWithPayment(
                $demoClient,
                collect([$pendingUnit]),
                $pendingStart,
                $pendingEnd,
                RentalStatus::PendingPayment,
                null,
                'Reserva a aguardar confirmação de pagamento.'
            );
        }
    }

    private function seedCurrentOperationalRentals(
        array $weightedPool,
        Collection $activeEquipment,
        Collection $operationalAdmins,
        Carbon $today,
    ): void {
        $partialAdmin = $operationalAdmins->firstWhere('email', 'partial@partial.com') ?? $operationalAdmins->first();
        $otherAdmin = $operationalAdmins->firstWhere('email', 'sofia.pacheco@alugueres-acores.pt')
            ?? $operationalAdmins->last();

        // A. 8 overdue active rentals (max_return_date 2–16 days ago)
        for ($i = 0; $i < 8; $i++) {
            $daysOverdue = [2, 3, 5, 7, 9, 12, 15, 19][$i];
            $duration = random_int(4, 10);
            $end = $today->copy()->subDays($daysOverdue);
            $start = $end->copy()->subDays($duration - 1);

            $units = $this->pickAvailableUnits($activeEquipment, $start, $today->copy()->addDays(2), $i === 0 ? 2 : 1);
            if ($units->isEmpty()) {
                continue;
            }

            $client = $weightedPool[array_rand($weightedPool)];
            $rental = $this->createRentalWithPayment(
                $client,
                $units,
                $start,
                $end,
                RentalStatus::Active,
                null,
                "Aluguer em atraso ({$daysOverdue} dias além da data limite de devolução)."
            );

            // Realistic admin ticket claim mix: 3 unclaimed, 2 claimed by partial, 2 by colleague, 1 expired (>7d)
            if ($i === 1 || $i === 2) {
                $rental->update([
                    'claimed_by_admin_id' => $partialAdmin?->id_admin,
                    'claimed_at' => now()->subDays(random_int(1, 3)),
                ]);
            } elseif ($i === 3 || $i === 4) {
                $rental->update([
                    'claimed_by_admin_id' => $otherAdmin?->id_admin,
                    'claimed_at' => now()->subDays(random_int(1, 4)),
                ]);
            } elseif ($i === 5) {
                $rental->update([
                    'claimed_by_admin_id' => $otherAdmin?->id_admin,
                    'claimed_at' => now()->subDays(9), // expired claim (>7d)
                ]);
            }
        }

        // B. 8 current active rentals (in progress, not overdue)
        for ($i = 0; $i < 8; $i++) {
            $start = $today->copy()->subDays(random_int(1, 5));
            $end = $today->copy()->addDays(random_int(2, 10));
            $units = $this->pickAvailableUnits($activeEquipment, $start, $end, $i === 0 ? 2 : 1);
            if ($units->isEmpty()) {
                continue;
            }

            $this->createRentalWithPayment(
                $weightedPool[array_rand($weightedPool)],
                $units,
                $start,
                $end,
                RentalStatus::Active,
                null,
                'Aluguer ativo em curso em obra.'
            );
        }

        // C. 7 upcoming reserved rentals
        for ($i = 0; $i < 7; $i++) {
            $start = $today->copy()->addDays(random_int(3, 22));
            $end = $start->copy()->addDays(random_int(3, 12));
            $units = $this->pickAvailableUnits($activeEquipment, $start, $end, $i === 0 ? 3 : 1);
            if ($units->isEmpty()) {
                continue;
            }

            $this->createRentalWithPayment(
                $weightedPool[array_rand($weightedPool)],
                $units,
                $start,
                $end,
                RentalStatus::Reserved,
                null,
                'Reserva paga e agendada para entrega em obra.'
            );
        }

        // D. 5 pending-payment rentals
        for ($i = 0; $i < 5; $i++) {
            $start = $today->copy()->addDays(random_int(5, 25));
            $end = $start->copy()->addDays(random_int(3, 8));
            $units = $this->pickAvailableUnits($activeEquipment, $start, $end, 1);
            if ($units->isEmpty()) {
                continue;
            }

            $this->createRentalWithPayment(
                $weightedPool[array_rand($weightedPool)],
                $units,
                $start,
                $end,
                RentalStatus::PendingPayment,
                null,
                'Pré-reserva a aguardar liquidação do pagamento.'
            );
        }
    }

    /**
     * Build a Pareto-weighted client pool:
     * - Top 3 mega-contractors (~10%) carry ~40% of rental demand
     * - Next 6 core repeat firms (incl. client@client.com) carry ~36%
     * - Regular firms carry ~21%
     * - Bottom 3 dormant outlier firms (~10%) carry ~3%
     *
     * @return list<Client>
     */
    private function buildParetoClientPool(Collection $clients): array
    {
        $megaEmails = [
            'r.medeiros@construtoraatlantica.pt',
            'm.sousa@micaelense-infra.pt',
            'c.pimentel@grupo-opa.pt',
        ];
        $coreEmails = [
            'client@client.com',
            'h.tavares@betaoinsular.pt',
            'a.raposo@terraplanagensnordeste.pt',
            'p.camara@fundacoesdovale.pt',
            'l.cabral@pavimentosinsulares.pt',
            't.costa@edificacoesvulcao.pt',
        ];
        $dormantEmails = [
            'm.pacheco@estruturaspovoacao.pt',
            'c.bento@marealta-obras.pt',
            's.nunes@eventosatlantico.pt',
        ];

        $pool = [];
        foreach ($clients as $client) {
            $weight = match (true) {
                in_array($client->email, $megaEmails, true) => 22,
                in_array($client->email, $coreEmails, true) => 10,
                in_array($client->email, $dormantEmails, true) => 1,
                default => 2,
            };

            for ($w = 0; $w < $weight; $w++) {
                $pool[] = $client;
            }
        }

        return $pool;
    }

    private function pickMegaClient(Collection $clients): Client
    {
        $megas = $clients->whereIn('email', [
            'r.medeiros@construtoraatlantica.pt',
            'm.sousa@micaelense-infra.pt',
            'c.pimentel@grupo-opa.pt',
        ])->values();

        return $megas->isNotEmpty() ? $megas->random() : $clients->random();
    }

    /**
     * @param  list<string>  $preferredCategories
     */
    private function pickAvailableUnits(
        Collection $pool,
        Carbon $start,
        Carbon $end,
        int $count,
        bool $preferDiscarded = false,
        array $preferredCategories = [],
    ): Collection {
        $candidates = $pool->filter(function (Equipment $unit) use ($start, $end): bool {
            if ($unit->acquired_date !== null && $start->lessThan($unit->acquired_date)) {
                return false;
            }
            if ($unit->trashed() && $unit->deleted_at !== null && $end->greaterThanOrEqualTo($unit->deleted_at->copy()->startOfDay())) {
                return false;
            }

            return $this->isUnitFree($unit, $start, $end);
        });

        if ($candidates->isEmpty()) {
            return collect();
        }

        if ($preferDiscarded) {
            $discardedCandidates = $candidates->filter(fn (Equipment $u): bool => $u->trashed());
            if ($discardedCandidates->count() >= $count) {
                return $discardedCandidates->shuffle()->take($count)->values();
            }
        }

        if ($preferredCategories !== [] && random_int(1, 100) <= 45) {
            $winterCandidates = $candidates->filter(
                fn (Equipment $u): bool => in_array($u->category?->name, $preferredCategories, true)
            );
            if ($winterCandidates->count() >= $count) {
                return $winterCandidates->shuffle()->take($count)->values();
            }
        }

        return $candidates->shuffle()->take(min($count, $candidates->count()))->values();
    }

    private function isUnitFree(Equipment $unit, Carbon $start, Carbon $end): bool
    {
        $pin = (int) $unit->pin;
        $fromStr = $start->toDateString();
        $toStr = $end->toDateString();

        foreach ($this->busyRanges[$pin] ?? [] as [$busyFrom, $busyTo]) {
            if ($fromStr <= $busyTo && $toStr >= $busyFrom) {
                return false;
            }
        }

        return true;
    }

    private function reserveUnitRange(Equipment $unit, Carbon $start, Carbon $end): void
    {
        $this->busyRanges[(int) $unit->pin][] = [$start->toDateString(), $end->toDateString()];
    }

    private function createRentalWithPayment(
        Client $client,
        Collection $units,
        Carbon $start,
        Carbon $end,
        RentalStatus $status,
        ?Carbon $returnDate,
        string $description,
    ): RentalRecord {
        $days = max(1, (int) $start->diffInDays($end) + 1);
        $discountRate = $this->pricing->discountRateForDays($days);
        $dailySum = (float) $units->sum(fn (Equipment $u): float => (float) ($u->specification?->time_price ?? 80.0));
        $subtotal = round($days * $dailySum, 2);
        $price = round($subtotal * (1 - $discountRate), 2);

        $worksiteId = ($client->worksites->isNotEmpty() && random_int(1, 100) <= 75)
            ? $client->worksites->random()->id_location
            : null;

        if ($worksiteId !== null) {
            $price = round($price + random_int(25, 90), 2); // delivery fee
        }

        $rental = RentalRecord::create([
            'id_user' => $client->id_user,
            'id_location' => $worksiteId,
            'order_status' => $status->value,
            'rental_date' => $start->toDateString(),
            'return_date' => $returnDate?->toDateString(),
            'max_return_date' => $end->toDateString(),
            'price' => $price,
            'description' => $description,
            'created_at' => $start->copy()->subDays(random_int(1, 5)),
            'updated_at' => ($returnDate ?? $start)->copy(),
        ]);

        $rental->equipment()->attach($units->pluck('pin')->all());

        if (in_array($status, [RentalStatus::Reserved, RentalStatus::Active, RentalStatus::Returned], true)) {
            foreach ($units as $unit) {
                $this->reserveUnitRange($unit, $start, $returnDate ?? $end);
            }

            Payment::create([
                'id_record' => $rental->id_record,
                'id_order' => null,
                'amount' => $price,
                'method' => random_int(1, 100) <= 80 ? 'card' : 'mbway',
                'card_holder' => $client->name,
                'card_last4' => (string) random_int(1000, 9999),
                'paid_at' => $start->copy()->subDays(random_int(0, 2)),
            ]);
        }

        return $rental;
    }
}
