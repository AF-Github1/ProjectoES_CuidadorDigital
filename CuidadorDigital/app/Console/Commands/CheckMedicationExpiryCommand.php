<?php

namespace App\Console\Commands;

use App\Enums\MedicationStatus;
use App\Events\MedicationExpiryAlertEvent;
use App\Models\Medication;
use App\Services\DashboardService;
use Illuminate\Console\Command;

class CheckMedicationExpiryCommand extends Command
{
    protected $signature = 'medications:check-expiry';

    protected $description = 'Verifica medicamentos expirados ou com embalagem aberta há mais de 1 ano.';

    public function handle(): int
    {
        $today = now()->startOfDay();
        $oneYearAgo = $today->copy()->subYear();

        Medication::query()
            ->with('nucleus')
            ->chunkById(100, function ($medications) use ($today, $oneYearAgo): void {
                foreach ($medications as $medication) {
                    if ($medication->expiry_date !== null && $medication->expiry_date->lt($today)) {
                        if ($medication->status !== MedicationStatus::Expired) {
                            $medication->forceFill(['status' => MedicationStatus::Expired])->save();
                            DashboardService::forgetForNucleus($medication->nucleus_id);
                        }

                        MedicationExpiryAlertEvent::dispatch($medication, 'expired');
                    }

                    if ($medication->opened_at !== null && $medication->opened_at->lte($oneYearAgo)) {
                        MedicationExpiryAlertEvent::dispatch($medication, 'open_too_long');
                    }
                }
            });

        return self::SUCCESS;
    }
}
