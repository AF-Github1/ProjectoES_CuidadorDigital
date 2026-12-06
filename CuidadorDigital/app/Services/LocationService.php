<?php

namespace App\Services;

use App\Enums\DeviceStatus;
use App\Models\Location;
use App\Models\LocationRecord;
use App\Models\Nucleus;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class LocationService
{
    public function recordLocation(
        Nucleus $nucleus,
        float $latitude,
        float $longitude,
        string $locationName,
        ?CarbonInterface $recordedAt = null,
    ): LocationRecord {
        $record = DB::transaction(function () use ($nucleus, $latitude, $longitude, $locationName, $recordedAt): LocationRecord {
            $roundedLat = round($latitude, 5);
            $roundedLng = round($longitude, 5);
            $cleanName = trim($locationName);

            $location = Location::firstOrCreate(
                [
                    'location_name' => $cleanName,
                    'latitude' => $roundedLat,
                    'longitude' => $roundedLng,
                ],
            );

            $record = LocationRecord::create([
                'location_id' => $location->id,
                'patient_id' => $nucleus->patient_id ?? $nucleus->super_admin_id,
                'nucleus_id' => $nucleus->id,
                'recorded_at' => $recordedAt ?? now(),
            ]);

            $nucleus->forceFill([
                'device_status' => DeviceStatus::Online,
                'last_device_heartbeat_at' => now(),
            ])->save();

            return $record->load('location');
        });

        DashboardService::forgetForNucleus($nucleus->id);

        return $record;
    }

    /**
     * @return Collection<int, LocationRecord>
     */
    public function historyForNucleus(
        Nucleus $nucleus,
        ?CarbonInterface $from = null,
        ?CarbonInterface $to = null,
        int $limit = 100,
    ): Collection {
        return LocationRecord::query()
            ->with('location')
            ->where('nucleus_id', $nucleus->id)
            ->when($from !== null, fn ($query) => $query->where('recorded_at', '>=', $from))
            ->when($to !== null, fn ($query) => $query->where('recorded_at', '<=', $to))
            ->orderByDesc('recorded_at')
            ->limit($limit)
            ->get();
    }

    /**
     * @return Collection<int, LocationRecord>
     */
    public function historyForPatient(
        User $patient,
        Nucleus $nucleus,
        ?CarbonInterface $from = null,
        ?CarbonInterface $to = null,
        int $limit = 100,
    ): Collection {
        return LocationRecord::query()
            ->with('location')
            ->where('nucleus_id', $nucleus->id)
            ->where('patient_id', $patient->id)
            ->when($from !== null, fn ($query) => $query->where('recorded_at', '>=', $from))
            ->when($to !== null, fn ($query) => $query->where('recorded_at', '<=', $to))
            ->orderByDesc('recorded_at')
            ->limit($limit)
            ->get();
    }
}
