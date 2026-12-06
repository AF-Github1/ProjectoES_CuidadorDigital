<?php

namespace App\Http\Controllers\Nucleus;

use App\Enums\NucleusPermission;
use App\Exceptions\InvalidInviteTokenException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Nucleus\AcceptInviteCodeRequest;
use App\Http\Requests\Nucleus\CreateInviteRequest;
use App\Models\InviteLink;
use App\Models\Nucleus;
use App\Services\ActiveNucleusResolver;
use App\Services\InviteService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class InviteController extends Controller
{
    public function __construct(
        private readonly InviteService $inviteService,
        private readonly ActiveNucleusResolver $nucleusResolver,
    ) {}

    public function index(Request $request): View|RedirectResponse
    {
        /** @var Nucleus|null $nucleus */
        $nucleus = $request->attributes->get('current_nucleus');
        if ($nucleus === null) {
            return redirect()->route('home')->with('info', 'Associe-se a um núcleo para gerir convites.');
        }

        Gate::authorize('createInvite', $nucleus);

        return view('settings.invites', [
            'nucleus' => $nucleus,
            'invites' => $nucleus->inviteLinks()
                ->with(['creator', 'usedByUser'])
                ->orderByDesc('id')
                ->limit(20)
                ->get(),
        ]);
    }

    public function show(Request $request, string $token): View
    {
        $invite = null;
        $errorMessage = null;

        try {
            $invite = $this->inviteService->findValidByTokenOrCode($token);
        } catch (InvalidInviteTokenException $e) {
            $errorMessage = $e->getMessage();
        }

        if ($request->user() === null && $invite !== null) {
            $request->session()->put('pending_invite_token', $invite->token);
        }

        return view('invites.show', [
            'invite' => $invite,
            'errorMessage' => $errorMessage,
        ]);
    }

    public function accept(Request $request, string $token): RedirectResponse
    {
        $user = $request->user();
        $membership = $this->inviteService->accept($token, $user);

        $nucleus = $membership->nucleus;
        $this->nucleusResolver->switchTo($user, $nucleus, $request);
        $request->session()->forget('pending_invite_token');

        return redirect()
            ->route('home')
            ->with('status', "Entrou no núcleo {$nucleus->name}.");
    }

    public function acceptByCode(AcceptInviteCodeRequest $request): RedirectResponse
    {
        $user = $request->user();
        $membership = $this->inviteService->accept($request->validated('code'), $user);

        $nucleus = $membership->nucleus;
        $this->nucleusResolver->switchTo($user, $nucleus, $request);

        return redirect()
            ->route('home')
            ->with('status', "Entrou no núcleo {$nucleus->name}.");
    }

    public function store(CreateInviteRequest $request, Nucleus $nucleus): RedirectResponse
    {
        Gate::authorize('createInvite', $nucleus);

        $permission = NucleusPermission::from($request->validated('permission'));
        if ($permission === NucleusPermission::Full && ! $request->user()->isSuperAdminOf($nucleus)) {
            abort(403, 'Apenas o Super Administrador pode gerar convites de Administrador.');
        }

        $expiresInHours = (int) ($request->validated('expires_in_hours') ?? 48);

        $invite = $this->inviteService->create($nucleus, $request->user(), $permission, $expiresInHours);

        return back()->with([
            'status' => "Convite criado com sucesso. Código: {$invite->code}",
            'created_invite_id' => $invite->id,
            'created_invite_code' => $invite->code,
            'created_invite_url' => route('invites.show', ['token' => $invite->token]),
        ]);
    }

    public function destroy(Request $request, Nucleus $nucleus, InviteLink $invite): RedirectResponse
    {
        Gate::authorize('createInvite', $nucleus);

        if ($invite->nucleus_id !== $nucleus->id) {
            abort(404);
        }

        if ($invite->permission === NucleusPermission::Full && ! $request->user()->isSuperAdminOf($nucleus)) {
            abort(403, 'Apenas o Super Administrador pode revogar convites de Administrador.');
        }

        if ($invite->isUsed()) {
            return back()->with('error', 'Este convite já foi utilizado e não pode ser revogado.');
        }

        $this->inviteService->revoke($invite);

        return back()->with('status', 'Convite revogado com sucesso.');
    }
}
