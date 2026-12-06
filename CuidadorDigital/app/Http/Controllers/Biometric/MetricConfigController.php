<?php

namespace App\Http\Controllers\Biometric;

use App\Http\Controllers\Controller;
use App\Http\Requests\Biometric\StoreMetricConfigRequest;
use App\Http\Requests\Biometric\UpdateMetricConfigRequest;
use App\Models\MetricConfig;
use App\Models\Nucleus;
use App\Services\BiometricService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class MetricConfigController extends Controller
{
    public function __construct(
        private readonly BiometricService $biometricService,
    ) {}

    public function create(Request $request): View|RedirectResponse
    {
        /** @var Nucleus|null $nucleus */
        $nucleus = $request->attributes->get('current_nucleus');
        if ($nucleus === null) {
            return redirect()->route('home')->with('info', 'Associe-se a um núcleo para configurar métricas.');
        }

        Gate::authorize('manageMetrics', $nucleus);

        return view('metrics.create', [
            'nucleus' => $nucleus,
            'configs' => $nucleus->metricConfigs()->orderBy('metric_type')->get(),
        ]);
    }

    public function store(StoreMetricConfigRequest $request): RedirectResponse
    {
        $nucleus = $this->requireNucleus($request);
        Gate::authorize('manageMetrics', $nucleus);

        $config = $this->biometricService->createConfig($nucleus, $request->validated());

        return redirect()
            ->route('metrics.create')
            ->with('status', "Métrica {$config->metric_type} configurada com sucesso.");
    }

    public function update(UpdateMetricConfigRequest $request, MetricConfig $metricConfig): RedirectResponse
    {
        $nucleus = $this->requireNucleus($request);

        if ($metricConfig->nucleus_id !== $nucleus->id) {
            abort(403, 'Não tem permissão para alterar esta métrica.');
        }

        Gate::authorize('manageMetrics', $nucleus);

        $this->biometricService->updateConfig($metricConfig, $request->validated());

        return redirect()
            ->route('metrics.create')
            ->with('status', 'Configuração da métrica atualizada.');
    }

    public function destroy(Request $request, MetricConfig $metricConfig): RedirectResponse
    {
        $nucleus = $this->requireNucleus($request);

        if ($metricConfig->nucleus_id !== $nucleus->id) {
            abort(403, 'Não tem permissão para remover esta métrica.');
        }

        Gate::authorize('manageMetrics', $nucleus);

        $this->biometricService->deleteConfig($metricConfig);

        return redirect()
            ->route('metrics.create')
            ->with('status', 'Métrica removida com sucesso.');
    }

    private function requireNucleus(Request $request): Nucleus
    {
        /** @var Nucleus|null $nucleus */
        $nucleus = $request->attributes->get('current_nucleus');

        if ($nucleus === null) {
            abort(403, 'Não existe nenhum núcleo ativo selecionado.');
        }

        return $nucleus;
    }
}
