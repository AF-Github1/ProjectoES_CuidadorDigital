<?php

namespace App\Http\Middleware;

use App\Models\Nucleus;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateDeviceOrSanctum
{
    public function handle(Request $request, Closure $next): Response
    {
        $patientParam = $request->route('patient');
        $patient = $patientParam instanceof User
            ? $patientParam
            : ($patientParam !== null ? User::find($patientParam) : null);

        $deviceToken = $request->header('X-Device-Token');
        if (is_string($deviceToken) && trim($deviceToken) !== '') {
            $nucleus = Nucleus::query()
                ->where('device_api_token', trim($deviceToken))
                ->when($patient !== null, fn ($query) => $query->where('patient_id', $patient->id))
                ->first();

            if ($nucleus !== null) {
                $request->attributes->set('device_nucleus', $nucleus);

                return $next($request);
            }
        }

        $sanctumUser = Auth::guard('sanctum')->user();
        if ($sanctumUser instanceof User) {
            Auth::setUser($sanctumUser);

            $nucleus = $patient !== null
                ? Nucleus::where('patient_id', $patient->id)->first()
                : null;

            if (
                $nucleus !== null
                && ($nucleus->patient_id === $sanctumUser->id || Gate::forUser($sanctumUser)->allows('manageMetrics', $nucleus))
            ) {
                $request->attributes->set('device_nucleus', $nucleus);

                return $next($request);
            }
        }

        Log::warning('device.auth_failed', [
            'path' => $request->path(),
            'ip' => $request->ip(),
            'patient_id' => $patient?->id,
        ]);

        return response()->json([
            'message' => 'Não autenticado.',
        ], 401);
    }
}
