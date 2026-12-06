<?php

use App\Exceptions\DomainException;
use App\Http\Middleware\AttachLogContext;
use App\Http\Middleware\AuthenticateDeviceOrSanctum;
use App\Http\Middleware\EnsureNucleusMember;
use App\Http\Middleware\RedirectToHttpsWhenConfigured;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Trust proxy headers forwarded by AWS ALB TLS termination.
        $middleware->trustProxies(at: '*');

        $middleware->append(RedirectToHttpsWhenConfigured::class);
        $middleware->append(AttachLogContext::class);
        $middleware->append(SecurityHeaders::class);

        $middleware->alias([
            'nucleus.member' => EnsureNucleusMember::class,
            'device.or.sanctum' => AuthenticateDeviceOrSanctum::class,
        ]);

        // Ensure authentication runs before resolving nucleus membership.
        $middleware->appendToPriorityList(AuthenticatesRequests::class, EnsureNucleusMember::class);

        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('home'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(function (Request $request, Throwable $e): bool {
            return $request->is('api/*') || $request->expectsJson();
        });

        $exceptions->render(function (DomainException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'message' => $e->getMessage(),
                ], $e->statusCode());
            }

            if ($e->statusCode() === 403) {
                abort(403, $e->getMessage());
            }

            return redirect()
                ->back()
                ->withInput()
                ->with('error', $e->getMessage());
        });
    })->create();
