<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Models\RentalRecord;
use Illuminate\Console\Command;

class ReleaseExpiredTickets extends Command
{
    protected $signature = 'tickets:release-expired';

    protected $description = 'Return claimed pending orders and overdue rentals to the waiting list after 7 days.';

    public function handle(): int
    {
        $cutoff = now()->subDays(7);

        $ordersReleased = Order::query()
            ->whereNotNull('claimed_by_admin_id')
            ->where('claimed_at', '<=', $cutoff)
            ->update([
                'claimed_by_admin_id' => null,
                'claimed_at' => null,
            ]);

        $rentalsReleased = RentalRecord::query()
            ->whereNotNull('claimed_by_admin_id')
            ->where('claimed_at', '<=', $cutoff)
            ->update([
                'claimed_by_admin_id' => null,
                'claimed_at' => null,
            ]);

        $this->info("Libertados {$ordersReleased} pedido(s) e {$rentalsReleased} aluguer(es) expirados.");

        return self::SUCCESS;
    }
}
