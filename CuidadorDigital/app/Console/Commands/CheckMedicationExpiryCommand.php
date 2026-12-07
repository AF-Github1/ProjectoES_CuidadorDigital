<?php

namespace App\Console\Commands;

use App\Enums\MedicationPackageStatus;
use App\Enums\MedicationStatus;
use App\Events\MedicationExpiryAlertEvent;
use App\Models\Medication;
use App\Services\DashboardService;
use App\Services\MedicationPackageService;
use Illuminate\Console\Command;

class CheckMedicationExpiryCommand extends Command
{
    protected $signature = 'medications:check-expiry';

    protected $description = 'Verifica embalagens e medicamentos expirados ou abertos além do prazo (1 ano comprimidos, 3 meses líquidos/cremes/colírios).';

    public function handle(MedicationPackageService $packageService): int
    {
        $today = now()->startOfDay();

        Medication::query()
            ->with(['nucleus', 'packages'])
            ->chunkById(100, function ($medications) use ($today, $packageService): void {
                foreach ($medications as $medication) {
                    if ($medication->packages->isNotEmpty()) {
                        $needsSync = false;

                        foreach ($medication->packages as $package) {
                            $package->setRelation('medication', $medication);

                            if (
                                $package->status->countsTowardsStock()
                                && $package->expiry_date !== null
                                && $package->expiry_date->lt($today)
                            ) {
                                $package->forceFill(['status' => MedicationPackageStatus::Expired])->save();
                                $needsSync = true;
                                MedicationExpiryAlertEvent::dispatch($medication, 'expired', $package);

                                continue;
                            }

                            if ($package->isOpenTooLong()) {
                                MedicationExpiryAlertEvent::dispatch($medication, 'open_too_long', $package);
                            }
                        }

                        if ($needsSync) {
                            $packageService->syncMedicationFromPackages($medication);
                        }

                        continue;
                    }

                    // Fallback for medications without tracked package rows.
                    if ($medication->expiry_date !== null && $medication->expiry_date->lt($today)) {
                        if ($medication->status !== MedicationStatus::Expired) {
                            $medication->forceFill(['status' => MedicationStatus::Expired])->save();
                            DashboardService::forgetForNucleus($medication->nucleus_id);
                        }

                        MedicationExpiryAlertEvent::dispatch($medication, 'expired');
                    }

                    if ($medication->isOpenTooLong()) {
                        MedicationExpiryAlertEvent::dispatch($medication, 'open_too_long');
                    }
                }
            });

        return self::SUCCESS;
    }
}
