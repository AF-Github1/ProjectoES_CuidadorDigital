<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Services\AccountRegistrationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function __construct(
        private readonly AccountRegistrationService $registrationService,
    ) {}

    public function create(Request $request): View
    {
        $inviteToken = $request->query('invite', $request->session()->get('pending_invite_token'));

        if (is_string($inviteToken) && $inviteToken !== '') {
            $request->session()->put('pending_invite_token', $inviteToken);
        }

        return view('auth.register', [
            'inviteToken' => is_string($inviteToken) ? $inviteToken : null,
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
                    'email' => __('auth.throttle', ['seconds' => $seconds]),
                ]);
        }

        RateLimiter::hit($throttleKey, 60);

        $validated = $request->validated();
        $inviteToken = $validated['invite_token'] ?? $request->session()->pull('pending_invite_token');

        $user = $this->registrationService->register($validated);

        Auth::login($user);
        $request->session()->regenerate();

        if (is_string($inviteToken) && $inviteToken !== '') {
            $request->session()->put('pending_invite_token', $inviteToken);

            if (Route::has('invites.show')) {
                return redirect()->route('invites.show', ['token' => $inviteToken]);
            }
        }

        return redirect()->route('home');
    }
}
