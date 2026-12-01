<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\AdminResource;
use App\Http\Resources\ClientResource;
use App\Models\Admin;
use App\Models\Client;
use App\Services\AdminActionLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function __construct(private AdminActionLogger $logger) {}

    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        $deviceName = $validated['device_name'] ?? 'api';

        $client = Client::where('email', $validated['email'])->first();
        if ($client && Hash::check($validated['password'], $client->password)) {
            $token = $client->createToken($deviceName)->plainTextToken;

            return response()->json([
                'token' => $token,
                'type' => 'client',
                'user' => new ClientResource($client),
            ]);
        }

        $admin = Admin::where('email', $validated['email'])->first();
        if ($admin && Hash::check($validated['password'], $admin->password)) {
            $token = $admin->createToken($deviceName)->plainTextToken;
            $this->logger->log($admin, "API: Iniciou sessão (dispositivo {$deviceName}).");

            return response()->json([
                'token' => $token,
                'type' => 'admin',
                'user' => new AdminResource($admin),
            ]);
        }

        throw ValidationException::withMessages([
            'email' => ['As credenciais fornecidas são inválidas.'],
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $token = $request->user()?->currentAccessToken();

        if ($token && method_exists($token, 'delete')) {
            $token->delete();
        }

        return response()->json([
            'message' => 'Sessão terminada com sucesso.',
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user();
        $isAdmin = $user instanceof Admin;

        return response()->json([
            'type' => $isAdmin ? 'admin' : 'client',
            'user' => $isAdmin ? new AdminResource($user) : new ClientResource($user),
        ]);
    }
}
