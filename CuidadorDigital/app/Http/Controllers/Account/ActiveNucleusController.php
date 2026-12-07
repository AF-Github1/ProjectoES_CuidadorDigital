<?php

namespace App\Http\Controllers\Account;

use App\Enums\NotificationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Account\SwitchNucleusRequest;
use App\Models\Nucleus;
use App\Services\ActiveNucleusResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ActiveNucleusController extends Controller
{
    public function __construct(
        private readonly ActiveNucleusResolver $nucleusResolver,
    ) {}

    public function index(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if ($user->isPatient()) {
            return redirect()->route('home');
        }

        $nuclei = $user->nuclei()
            ->with([
                'patient',
                'members' => fn ($q) => $q->where('user_id', $user->id),
            ])
            ->withCount([
                'notifications as unread_notifications_count' => fn ($q) => $q->where('status', NotificationStatus::Unread->value),
            ])
            ->orderBy('nuclei.name')
            ->get();

        $activeNucleusId = $request->session()->get(ActiveNucleusResolver::SESSION_KEY);

        return view('nuclei.index', [
            'user' => $user,
            'nuclei' => $nuclei,
            'activeNucleusId' => $activeNucleusId,
        ]);
    }

    public function store(SwitchNucleusRequest $request): RedirectResponse
    {
        $nucleus = Nucleus::findOrFail($request->validated('nucleus_id'));

        $this->nucleusResolver->switchTo($request->user(), $nucleus, $request);

        return redirect()
            ->route('home')
            ->with('status', "Núcleo ativo alterado para {$nucleus->name}.");
    }
}
