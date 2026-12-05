<?php

namespace App\Services;

use App\Enums\DeviceStatus;
use App\Events\IrregularMetricDetectedEvent;
use App\Models\MetricConfig;
use App\Models\MetricRecord;
use App\Models\Nucleus;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;

class BiometricService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function createConfig(Nucleus $nucleus, array $data): MetricConfig
    {
        $minLimit = (float) $data['min_limit'];
        $maxLimit = (float) $data['max_limit'];

        if ($minLimit >= $maxLimit) {
            throw new InvalidArgumentException('O limite mínimo deve ser inferior ao limite máximo.');
        }

        $config = MetricConfig::create([
            'nucleus_id' => $nucleus->id,
            'metric_type' => trim((string) $data['metric_type']),
            'webhook_source' => isset($data['webhook_source']) && $data['webhook_source'] !== ''
                ? trim((string) $data['webhook_source'])
                : null,
            'unit' => trim((string) $data['unit']),
            'min_limit' => $minLimit,
            'max_limit' => $maxLimit,
            'is_active' => $data['is_active'] ?? true,
        ]);

        Cache::forget("dashboard:nucleus:{$nucleus->id}");

        Log::info('biometric.config_created', [
            'nucleus_id' => $nucleus->id,
            'metric_config_id' => $config->id,
            'metric_type' => $config->metric_type,
        ]);

        return $config;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateConfig(MetricConfig $config, array $data): MetricConfig
    {
        $minLimit = array_key_exists('min_limit', $data) ? (float) $data['min_limit'] : $config->min_limit;
        $maxLimit = array_key_exists('max_limit', $data) ? (float) $data['max_limit'] : $config->max_limit;

        if ($minLimit >= $maxLimit) {
            throw new InvalidArgumentException('O limite mínimo deve ser inferior ao limite máximo.');
        }

        $config->fill($data);
        $config->save();

        Cache::forget("dashboard:nucleus:{$config->nucleus_id}");

        return $config->fresh();
    }

    public function deleteConfig(MetricConfig $config): void
    {
        $nucleusId = $config->nucleus_id;
        $config->delete();

        Cache::forget("dashboard:nucleus:{$nucleusId}");
    }

    public function recordReading(
        Nucleus $nucleus,
        MetricConfig $config,
        float $value,
        ?CarbonInterface $recordedAt = null,
    ): MetricRecord {
        $record = DB::transaction(function () use ($nucleus, $config, $value, $recordedAt): MetricRecord {
            $isIrregular = $config->isValueIrregular($value);

            $record = MetricRecord::create([
                'nucleus_id' => $nucleus->id,
                'patient_id' => $nucleus->patient_id,
                'metric_config_id' => $config->id,
                'value' => $value,
                'unit' => $config->unit,
                'is_irregular' => $isIrregular,
                'recorded_at' => $recordedAt ?? now(),
            ]);

            $nucleus->forceFill([
                'device_status' => DeviceStatus::Online,
                'last_device_heartbeat_at' => now(),
            ])->save();

            if ($isIrregular) {
                Log::warning('biometric.irregular_detected', [
                    'nucleus_id' => $nucleus->id,
                    'metric_config_id' => $config->id,
                    'metric_type' => $config->metric_type,
                    'value' => $value,
                    'min_limit' => $config->min_limit,
                    'max_limit' => $config->max_limit,
                ]);

                IrregularMetricDetectedEvent::dispatch($record, $config);
            }

            return $record;
        });

        Cache::forget("dashboard:nucleus:{$nucleus->id}");

        return $record;
    }
}
