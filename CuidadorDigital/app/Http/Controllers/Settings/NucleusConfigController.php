<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Nucleus\UpdateNucleusConfigRequest;
use App\Models\Nucleus;
use App\Services\NucleusConfigService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class NucleusConfigController extends Controller
{
    public function __construct(
        private readonly NucleusConfigService $configService,
    ) {}

    public function edit(Request $request): View|RedirectResponse
    {
        /** @var Nucleus|null $nucleus */
        $nucleus = $request->attributes->get('current_nucleus');
        if ($nucleus === null) {
            return redirect()->route('home')->with('info', 'Associe-se a um núcleo para gerir notificações.');
        }

        $nucleus->loadMissing('config');

        return view('settings.notifications', [
            'nucleus' => $nucleus,
            'config' => $nucleus->config,
            'canManageConfig' => $request->user()->can('manageConfig', $nucleus),
        ]);
    }

    public function update(UpdateNucleusConfigRequest $request): RedirectResponse
    {
        $nucleus = $this->requireNucleus($request);
        Gate::authorize('manageConfig', $nucleus);

        $this->configService->update($nucleus, $request->validated());

        return redirect()
            ->route('settings.notifications.edit')
            ->with('status', 'Configurações de notificações atualizadas com sucesso.');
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
