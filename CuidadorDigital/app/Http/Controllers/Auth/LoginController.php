<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use App\Services\ActiveNucleusResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function create(Request $request): View
    {
        if (is_string($request->query('invite')) && $request->query('invite') !== '') {
            $request->session()->put('pending_invite_token', $request->query('invite'));
        }

        return view('auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $credentials = $request->only('email', 'password');
        $throttleKey = 'login:'.$credentials['email'].'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            Log::warning('auth.login_throttled', [
                'email' => $credentials['email'],
                'ip' => $request->ip(),
                'retry_after_seconds' => $seconds,
            ]);

            return back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors([
                    'email' => __('auth.throttle', ['seconds' => $seconds]),
                ]);
        }

        $user = User::query()
            ->whereRaw('LOWER(email) = ?', [mb_strtolower((string) $credentials['email'])])
            ->first();

        if ($user === null || ! Hash::check((string) $credentials['password'], $user->password)) {
            RateLimiter::hit($throttleKey, 60);

            Log::warning('auth.login_failed', [
                'email' => $credentials['email'],
                'ip' => $request->ip(),
            ]);

            return back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors([
                    'email' => 'Email ou palavra-passe incorretos.',
                ]);
        }

        Auth::login($user, $request->boolean('remember'));

        RateLimiter::clear($throttleKey);
        $request->session()->regenerate();

        Log::info('auth.login_succeeded', [
            'user_id' => $request->user()->id,
        ]);

        $pendingInviteToken = $request->session()->pull('pending_invite_token');
        if (is_string($pendingInviteToken) && $pendingInviteToken !== '' && Route::has('invites.show')) {
            return redirect()->route('invites.show', ['token' => $pendingInviteToken]);
        }

        if ($user->isCaregiver()) {
            $request->session()->forget(ActiveNucleusResolver::SESSION_KEY);

            return redirect()->route('nuclei.index');
        }

        return redirect()->intended(route('home'));
    }
}
