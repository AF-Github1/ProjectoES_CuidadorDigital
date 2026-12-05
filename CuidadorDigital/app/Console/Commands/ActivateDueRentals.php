<?php

namespace App\Console\Commands;

use App\Commands\CommandInvoker;
use App\Commands\DeliverRentalCommand;
use App\Enums\RentalStatus;
use App\Exceptions\InvalidRentalTransition;
use App\Models\RentalRecord;
use Illuminate\Console\Command;

class ActivateDueRentals extends Command
{
    protected $signature = 'rentals:activate-due';

    protected $description = 'Activate reserved rentals whose rental_date is today or earlier.';

    public function handle(CommandInvoker $invoker): int
    {
        $dueRentals = RentalRecord::query()
            ->where('order_status', RentalStatus::Reserved->value)
            ->whereDate('rental_date', '<=', today()->toDateString())
            ->get();

        $activated = 0;
        $skipped = 0;

        foreach ($dueRentals as $rental) {
            try {
                $invoker->run(new DeliverRentalCommand($rental), null);
                $activated++;
            } catch (InvalidRentalTransition $e) {
                $skipped++;
                $this->warn("Ignorado aluguer #{$rental->id_record}: {$e->getMessage()}");
            }
        }

        $this->info("Ativados {$activated} aluguer(es) reservados.".($skipped > 0 ? " ({$skipped} ignorado(s))." : ''));

        return self::SUCCESS;
    }
}
