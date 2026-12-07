<?php

namespace App\Http\Controllers\Auth;

use App\Exceptions\InvalidInviteTokenException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Services\AccountRegistrationService;
use App\Services\ActiveNucleusResolver;
use App\Services\InviteService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function __construct(
        private readonly AccountRegistrationService $registrationService,
        private readonly InviteService $inviteService,
        private readonly ActiveNucleusResolver $nucleusResolver,
    ) {}

    public function create(Request $request): View
    {
        if ($request->boolean('cancel_invite')) {
            $request->session()->forget('pending_invite_token');
        }

        $inviteToken = $request->query('invite', $request->session()->get('pending_invite_token'));

        if (is_string($inviteToken) && $inviteToken !== '') {
            $request->session()->put('pending_invite_token', $inviteToken);
        }

        return view('auth.register', [
            'inviteToken' => is_string($inviteToken) && $inviteToken !== '' ? $inviteToken : null,
        ]);
    }

    public function store(RegisterRequest $request): RedirectResponse
    {
        $throttleKey = 'register:'.$request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 10)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            Log::warning('auth.register_throttled', [
                'ip' => $request->ip(),
                'retry_after_seconds' => $seconds,
            ]);

            return back()
                ->withInput($request->except('password', 'password_confirmation'))
                ->withErrors([
                    'email' => "Demasiadas tentativas de registo. Tente novamente dentro de {$seconds} segundos.",
                ]);
        }

        RateLimiter::hit($throttleKey, 60);

        $validated = $request->validated();
        $sessionInviteToken = $request->session()->pull('pending_invite_token');
        $inviteToken = $validated['invite_token'] ?? $sessionInviteToken;

        if (is_string($inviteToken) && $inviteToken !== '') {
            try {
                $this->inviteService->findValidByTokenOrCode($inviteToken);
            } catch (InvalidInviteTokenException $e) {
                return back()
                    ->withInput($request->except('password', 'password_confirmation'))
                    ->withErrors(['invite_token' => $e->getMessage()]);
            }
        }

        $user = $this->registrationService->register($validated);

        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->forget('pending_invite_token');

        if (is_string($inviteToken) && $inviteToken !== '') {
            try {
                $membership = $this->inviteService->accept($inviteToken, $user);

                if ($user->isCaregiver()) {
                    $this->nucleusResolver->switchTo($user, $membership->nucleus, $request);
                }

                return redirect()
                    ->route('home')
                    ->with('status', "Conta criada e associada ao núcleo {$membership->nucleus->name}.");
            } catch (InvalidInviteTokenException $e) {
                return redirect()
                    ->route('home')
                    ->with('error', $e->getMessage());
            }
        }

        return redirect()->route('home');
    }
}
