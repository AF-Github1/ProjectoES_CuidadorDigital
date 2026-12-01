<?php

namespace App\Console\Commands;

use App\Commands\CommandInvoker;
use App\Commands\DeliverRentalCommand;
use App\Enums\RentalStatus;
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

        foreach ($dueRentals as $rental) {
            $invoker->run(new DeliverRentalCommand($rental), null);
            $activated++;
        }

        $this->info("Ativados {$activated} aluguer(es) reservados.");

        return self::SUCCESS;
    }
}
