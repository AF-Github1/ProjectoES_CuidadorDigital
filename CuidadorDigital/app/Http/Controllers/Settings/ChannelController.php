<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Channel\StoreChannelRequest;
use App\Models\Channel;
use App\Models\Nucleus;
use App\Services\ChannelService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ChannelController extends Controller
{
    public function __construct(
        private readonly ChannelService $channelService,
    ) {}

    public function index(Request $request): View|RedirectResponse
    {
        /** @var Nucleus|null $nucleus */
        $nucleus = $request->attributes->get('current_nucleus');
        if ($nucleus === null) {
            return redirect()->route('home')->with('info', 'Associe-se a um núcleo para gerir canais externos.');
        }

        Gate::authorize('manageChannels', $nucleus);

        return view('settings.channels', [
            'nucleus' => $nucleus,
            'channels' => $nucleus->channels()->orderByDesc('id')->get(),
        ]);
    }

    public function store(StoreChannelRequest $request): RedirectResponse
    {
        $nucleus = $this->requireNucleus($request);
        Gate::authorize('manageChannels', $nucleus);

        $this->channelService->create($nucleus, $request->validated());

        return redirect()
            ->route('settings.channels.index')
            ->with('status', 'Canal externo adicionado com sucesso.');
    }

    public function test(Request $request, Channel $channel): RedirectResponse
    {
        $nucleus = $this->requireNucleus($request);
        if ($channel->nucleus_id !== $nucleus->id) {
            abort(403);
        }

        Gate::authorize('manageChannels', $nucleus);

        $ok = $this->channelService->testChannel($channel);

        return redirect()
            ->route('settings.channels.index')
            ->with(
                $ok ? 'status' : 'error',
                $ok ? 'Teste de envio concluído com sucesso.' : 'Não foi possível contactar o canal selecionado.'
            );
    }

    public function destroy(Request $request, Channel $channel): RedirectResponse
    {
        $nucleus = $this->requireNucleus($request);
        if ($channel->nucleus_id !== $nucleus->id) {
            abort(403);
        }

        Gate::authorize('manageChannels', $nucleus);

        $this->channelService->delete($channel);

        return redirect()
            ->route('settings.channels.index')
            ->with('status', 'Canal externo removido.');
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
