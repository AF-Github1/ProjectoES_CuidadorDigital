<?php

namespace App\Console\Commands;

use App\Models\Nucleus;
use App\Services\BiometricService;
use App\Services\LocationService;
use Illuminate\Console\Command;

class SimulateDeviceTelemetry extends Command
{
    protected $signature = 'device:simulate
        {nucleusId : ID do núcleo}
        {--metric=Oxigénio : Nome da métrica monitorizada}
        {--value= : Valor numérico da leitura (aleatório se omitido)}
        {--location= : Nome da localização opcional}
        {--lat=37.7412 : Latitude}
        {--lng=-25.6756 : Longitude}';

    protected $description = 'Simula o envio de telemetria biométrica e localização de um dispositivo IoT para um núcleo.';

    public function handle(BiometricService $biometricService, LocationService $locationService): int
    {
        $nucleus = Nucleus::find($this->argument('nucleusId'));
        if ($nucleus === null) {
            $this->error('Núcleo não encontrado.');

            return self::FAILURE;
        }

        $metricName = mb_strtolower(trim((string) $this->option('metric')));
        $config = $nucleus->metricConfigs()
            ->where('is_active', true)
            ->get()
            ->first(fn ($c) => mb_strtolower($c->metric_type) === $metricName);

        if ($config === null) {
            $this->error("Métrica '{$this->option('metric')}' não configurada neste núcleo.");

            return self::FAILURE;
        }

        $rawValue = $this->option('value');
        $value = $rawValue !== null && $rawValue !== ''
            ? (float) $rawValue
            : round($config->min_limit + (($config->max_limit - $config->min_limit) * (mt_rand(15, 85) / 100)), 1);

        $record = $biometricService->recordReading($nucleus, $config, $value);

        if ($record->is_irregular) {
            $this->warn("Leitura registada: {$config->metric_type} = {$value}{$config->unit} — IRREGULAR — alerta disparado!");
        } else {
            $this->info("Leitura registada: {$config->metric_type} = {$value}{$config->unit} — Normal.");
        }

        $locationName = $this->option('location');
        if (is_string($locationName) && trim($locationName) !== '') {
            $lat = (float) $this->option('lat');
            $lng = (float) $this->option('lng');
            $locationService->recordLocation($nucleus, $lat, $lng, trim($locationName));
            $this->info("Localização registada: {$locationName} ({$lat}, {$lng}).");
        }

        return self::SUCCESS;
    }
}
