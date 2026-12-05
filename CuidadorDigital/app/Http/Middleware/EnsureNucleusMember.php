<?php

namespace App\Http\Middleware;

use App\Models\Nucleus;
use App\Services\ActiveNucleusResolver;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class EnsureNucleusMember
{
    public function __construct(
        private readonly ActiveNucleusResolver $nucleusResolver,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null) {
            abort(401);
        }

        $routeNucleus = $request->route('nucleus');

        if ($routeNucleus !== null) {
            $nucleus = $routeNucleus instanceof Nucleus
                ? $routeNucleus
                : Nucleus::findOrFail($routeNucleus);

            if ($user->membershipFor($nucleus) === null) {
                Log::warning('authorization.nucleus_denied', [
                    'user_id' => $user->id,
                    'nucleus_id' => $nucleus->id,
                    'path' => $request->path(),
                ]);

                abort(403, 'Não tem permissão para aceder a este núcleo.');
            }

            $request->attributes->set('current_nucleus', $nucleus);

            return $next($request);
        }

        $activeNucleus = $this->nucleusResolver->resolve($user, $request);

        if ($activeNucleus !== null) {
            $request->attributes->set('current_nucleus', $activeNucleus);
        }

        return $next($request);
    }
}
