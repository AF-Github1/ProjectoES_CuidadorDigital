<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ApiLoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Resources\NucleusResource;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\AccountRegistrationService;
use App\Services\InviteService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Laravel\Sanctum\PersonalAccessToken;

class AuthController extends Controller
{
    public function __construct(
        private readonly AccountRegistrationService $registrationService,
        private readonly InviteService $inviteService,
    ) {}

    public function register(RegisterRequest $request): JsonResponse
    {
        $throttleKey = 'api-register:'.$request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 10)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return response()->json([
                'message' => "Demasiadas tentativas de registo. Tente novamente dentro de {$seconds} segundos.",
            ], 429, ['Retry-After' => (string) $seconds]);
        }

        RateLimiter::hit($throttleKey, 60);

        $validated = $request->validated();

        $user = DB::transaction(function () use ($validated): User {
            $user = $this->registrationService->register($validated);

            if (! empty($validated['invite_token'])) {
                $this->inviteService->accept((string) $validated['invite_token'], $user);
            }

            return $user;
        });

        $token = $user->createToken('api-client')->plainTextToken;
        $nuclei = $user->nuclei()->with('config')->orderBy('nuclei.id')->get();
        $request->setUserResolver(static fn () => $user);

        return response()->json([
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => new UserResource($user),
            'nuclei' => NucleusResource::collection($nuclei),
        ], 201);
    }

    public function login(ApiLoginRequest $request): JsonResponse
    {
        $email = $request->validated('email');
        $password = $request->validated('password');
        $deviceName = (string) ($request->validated('device_name') ?: 'api-client');
        $throttleKey = 'api-login:'.$email.'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            Log::warning('api.login_throttled', [
                'email' => $email,
                'ip' => $request->ip(),
                'retry_after_seconds' => $seconds,
            ]);

            return response()->json([
                'message' => __('auth.throttle', ['seconds' => $seconds]),
            ], 429, ['Retry-After' => (string) $seconds]);
        }

        $user = User::query()
            ->whereRaw('LOWER(email) = ?', [mb_strtolower((string) $email)])
            ->first();

        if ($user === null || ! Hash::check($password, $user->password)) {
            RateLimiter::hit($throttleKey, 60);

            Log::warning('api.login_failed', [
                'email' => $email,
                'ip' => $request->ip(),
            ]);

            return response()->json([
                'message' => 'Credenciais inválidas.',
            ], 401);
        }

        RateLimiter::clear($throttleKey);

        $token = $user->createToken($deviceName)->plainTextToken;
        $nuclei = $user->nuclei()->with('config')->orderBy('nuclei.id')->get();
        $request->setUserResolver(static fn () => $user);

        Log::info('api.login_succeeded', ['user_id' => $user->id]);

        return response()->json([
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => new UserResource($user),
            'nuclei' => NucleusResource::collection($nuclei),
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user();
        $nuclei = $user->nuclei()->with('config')->orderBy('nuclei.id')->get();

        return response()->json([
            'user' => new UserResource($user),
            'nuclei' => NucleusResource::collection($nuclei),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $token = $request->user()?->currentAccessToken();

        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        }

        return response()->json([
            'message' => 'Sessão terminada com sucesso.',
        ]);
    }
}
