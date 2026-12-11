<?php

namespace App\Console\Commands;

use App\Models\MetricConfig;
use App\Models\Nucleus;
use App\Services\BiometricService;
use App\Services\LocationService;
use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

# Simulador de dispositivos de monitorização
class SimulateDeviceTelemetry extends Command
{   # Comandos para serem chamados por device:simulate -Opcao de forma a testar comportamento
    protected $signature = 'device:simulate 
        {nucleusId? : ID do núcleo (omitido quando usa --all)}
        {--all : Simula telemetria para todos os núcleos com métricas ativas}
        {--metric= : Nome da métrica monitorizada (todas em --all, ou Oxigénio por omissão)}
        {--value= : Valor numérico da leitura (aleatório se omitido)}
        {--anomaly : Força uma leitura fora dos limites para disparar alerta}
        {--location= : Nome da localização opcional}
        {--lat=37.7412 : Latitude}
        {--lng=-25.6756 : Longitude}
        {--via-http : Envia leituras via pedido HTTP para /api/process com X-Device-Token}';

    protected $description = 'Simula o envio de telemetria biométrica e localização de um dispositivo IoT para um ou todos os núcleos.';

    /**
     * @var list<array{name: string, lat: float, lng: float}>
     */
    private const DEMO_LOCATIONS = [
        ['name' => 'Em casa', 'lat' => 37.74120, 'lng' => -25.67560],
        ['name' => 'Em casa', 'lat' => 37.74120, 'lng' => -25.67560],
        ['name' => 'Em casa', 'lat' => 37.74120, 'lng' => -25.67560],
        ['name' => 'Jardim António Borges', 'lat' => 37.74380, 'lng' => -25.67610],
        ['name' => 'Farmácia Central', 'lat' => 37.73960, 'lng' => -25.66920],
        ['name' => 'Parque Urbano', 'lat' => 37.74840, 'lng' => -25.65790],
    ];

    public function handle(BiometricService $biometricService, LocationService $locationService): int
    { # percorrer nucleos com metricas ativas
        $runAll = (bool) $this->option('all'); 
        $nucleusId = $this->argument('nucleusId');

        if (! $runAll && ($nucleusId === null || $nucleusId === '')) {
            $runAll = true;
        }

        if ($runAll) {
            return $this->simulateAllNuclei($biometricService, $locationService);
        }

        $nucleus = Nucleus::find($nucleusId);
        if ($nucleus === null) {
            $this->error('Núcleo não encontrado.');

            return self::FAILURE;
        }

        $metricOption = $this->option('metric');
        $metricName = mb_strtolower(trim((string) ($metricOption ?: 'Oxigénio')));
        $config = $nucleus->metricConfigs()
            ->where('is_active', true)
            ->get()
            ->first(fn (MetricConfig $c): bool => mb_strtolower($c->metric_type) === $metricName);

        if ($config === null) {
            $label = $metricOption ?: 'Oxigénio';
            $this->error("Métrica '{$label}' não configurada neste núcleo.");

            return self::FAILURE;
        }

        $value = $this->resolveReadingValue($config, (bool) $this->option('anomaly'));
        $isIrregular = $this->sendMetric($nucleus, $config, $value, $biometricService);

        if ($isIrregular) {
            $this->warn("Leitura registada: {$config->metric_type} = {$value}{$config->unit} — IRREGULAR — alerta disparado!");
        } else {
            $this->info("Leitura registada: {$config->metric_type} = {$value}{$config->unit} — Normal.");
        }

        $locationName = $this->option('location');
        if (is_string($locationName) && trim($locationName) !== '') {
            $lat = (float) $this->option('lat');
            $lng = (float) $this->option('lng');
            $this->sendLocation($nucleus, $lat, $lng, trim($locationName), $locationService);
            $this->info("Localização registada: {$locationName} ({$lat}, {$lng}).");
        }

        return self::SUCCESS;
    }

    private function simulateAllNuclei(BiometricService $biometricService, LocationService $locationService): int
    {
        $forceAnomaly = (bool) $this->option('anomaly');
        $anomalyChance = max(0, min(100, (int) config('services.device_simulator.anomaly_chance_pct', 0)));
        $metricFilter = is_string($this->option('metric')) && trim($this->option('metric')) !== ''
            ? mb_strtolower(trim($this->option('metric')))
            : null;

        $nuclei = Nucleus::query()
            ->with(['metricConfigs' => fn ($q) => $q->where('is_active', true)])
            ->whereNotNull('patient_id')
            ->get();

        $simulatedCount = 0;

        foreach ($nuclei as $nucleus) {
            $configs = $nucleus->metricConfigs;
            if ($metricFilter !== null) {
                $configs = $configs->filter(
                    fn (MetricConfig $c): bool => mb_strtolower($c->metric_type) === $metricFilter
                );
            }

            if ($configs->isEmpty()) {
                continue;
            }

            foreach ($configs as $config) {
                $triggerAnomaly = $forceAnomaly || ($anomalyChance > 0 && mt_rand(1, 100) <= $anomalyChance);
                $value = $this->resolveReadingValue($config, $triggerAnomaly);
                $isIrregular = $this->sendMetric($nucleus, $config, $value, $biometricService);

                $status = $isIrregular ? 'IRREGULAR' : 'Normal';
                $this->info("[Núcleo #{$nucleus->id}] {$config->metric_type} = {$value}{$config->unit} ({$status})");
                $simulatedCount++;
            }

            $locationOption = $this->option('location');
            if (is_string($locationOption) && trim($locationOption) !== '') {
                $locName = trim($locationOption);
                $lat = (float) $this->option('lat');
                $lng = (float) $this->option('lng');
            } else {
                $picked = self::DEMO_LOCATIONS[array_rand(self::DEMO_LOCATIONS)];
                $locName = $picked['name'];
                $lat = $picked['lat'];
                $lng = $picked['lng'];
            }

            $this->sendLocation($nucleus, $lat, $lng, $locName, $locationService);
            $this->info("[Núcleo #{$nucleus->id}] Localização = {$locName} ({$lat}, {$lng})");
        }

        if ($simulatedCount === 0) {
            $this->info('Nenhum núcleo com métricas ativas para simular.');
        }

        return self::SUCCESS;
    }

    private function resolveReadingValue(MetricConfig $config, bool $forceAnomaly): float
    {
        $rawValue = $this->option('value');
        if ($rawValue !== null && $rawValue !== '') {
            return (float) $rawValue;
        }

        $span = max(1.0, (float) ($config->max_limit - $config->min_limit));

        if ($forceAnomaly) {
            $delta = max(2.0, round($span * 0.25, 1));

            return round($config->min_limit - $delta, 1);
        }

        return round($config->min_limit + ($span * (mt_rand(20, 80) / 100)), 1);
    }

    private function sendMetric(
        Nucleus $nucleus,
        MetricConfig $config,
        float $value,
        BiometricService $biometricService,
    ): bool {
        if ($this->shouldUseHttp($nucleus)) {
            $url = rtrim((string) config('app.url'), '/')."/api/process/patients/{$nucleus->patient_id}/metrics";

            try {
                $response = Http::withHeaders([
                    'X-Device-Token' => (string) $nucleus->device_api_token,
                ])
                    ->acceptJson()
                    ->timeout(10)
                    ->post($url, [
                        'metric_config_id' => $config->id,
                        'value' => $value,
                    ]);

                if ($response->successful()) {
                    return (bool) $response->json('data.is_irregular', $config->isValueIrregular($value));
                }

                Log::warning('device.simulator_http_failed', [
                    'nucleus_id' => $nucleus->id,
                    'endpoint' => 'metrics',
                    'status' => $response->status(),
                ]);
            } catch (ConnectionException $e) {
                Log::warning('device.simulator_http_connection_error', [
                    'nucleus_id' => $nucleus->id,
                    'endpoint' => 'metrics',
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $record = $biometricService->recordReading($nucleus, $config, $value);

        return (bool) $record->is_irregular;
    }

    private function sendLocation(
        Nucleus $nucleus,
        float $lat,
        float $lng,
        string $locationName,
        LocationService $locationService,
    ): void {
        if ($this->shouldUseHttp($nucleus)) {
            $url = rtrim((string) config('app.url'), '/')."/api/process/patients/{$nucleus->patient_id}/locations";

            try {
                $response = Http::withHeaders([
                    'X-Device-Token' => (string) $nucleus->device_api_token,
                ])
                    ->acceptJson()
                    ->timeout(10)
                    ->post($url, [
                        'latitude' => $lat,
                        'longitude' => $lng,
                        'location_name' => $locationName,
                    ]);

                if ($response->successful()) {
                    return;
                }

                Log::warning('device.simulator_http_failed', [
                    'nucleus_id' => $nucleus->id,
                    'endpoint' => 'locations',
                    'status' => $response->status(),
                ]);
            } catch (ConnectionException $e) {
                Log::warning('device.simulator_http_connection_error', [
                    'nucleus_id' => $nucleus->id,
                    'endpoint' => 'locations',
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $locationService->recordLocation($nucleus, $lat, $lng, $locationName);
    }

    private function shouldUseHttp(Nucleus $nucleus): bool
    {
        if (! $this->option('via-http')) {
            return false;
        }

        $baseUrl = trim((string) config('app.url'));

        return $baseUrl !== ''
            && $nucleus->patient_id !== null
            && is_string($nucleus->device_api_token)
            && $nucleus->device_api_token !== '';
    }
}
