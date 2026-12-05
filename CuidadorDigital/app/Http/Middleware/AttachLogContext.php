<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class AttachLogContext
{
    public function handle(Request $request, Closure $next): Response
    {
        $requestId = $this->resolveRequestId($request);

        $context = [
            'request_id' => $requestId,
            'method' => $request->method(),
            'path' => $request->path(),
            'ip' => $request->ip(),
        ];

        if ($request->user() !== null) {
            $context['user_id'] = $request->user()->getAuthIdentifier();
        }

        Log::shareContext($context);

        /** @var Response $response */
        $response = $next($request);

        if ($request->user() !== null && ! array_key_exists('user_id', $context)) {
            Log::shareContext([
                'user_id' => $request->user()->getAuthIdentifier(),
            ]);
        }

        $response->headers->set('X-Request-Id', $requestId);

        return $response;
    }

    private function resolveRequestId(Request $request): string
    {
        $incoming = $request->header('X-Request-Id');

        if (! is_string($incoming)) {
            return Str::uuid()->toString();
        }

        $sanitized = substr((string) preg_replace('/[^A-Za-z0-9._-]/', '', trim($incoming)), 0, 64);

        return $sanitized !== '' ? $sanitized : Str::uuid()->toString();
    }
}
