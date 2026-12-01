<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureNotAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        if (auth('admin')->check()) {
            abort(403, 'Contas de administração não podem efetuar alugueres.');
        }

        return $next($request);
    }
}
