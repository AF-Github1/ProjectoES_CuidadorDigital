<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RedirectToHttpsWhenConfigured
{
    public function handle(Request $request, Closure $next): Response
    {
        if (
            app()->environment('production')
            && str_starts_with((string) config('app.url'), 'https://')
            && ! $request->isSecure()
            && ! $request->is('up')
            && ! $request->is('api/health')
        ) {
            return redirect()->secure($request->getRequestUri(), 301);
        }

        return $next($request);
    }
}
