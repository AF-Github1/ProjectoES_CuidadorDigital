<?php

use App\Exceptions\EquipmentUnavailable;
use App\Exceptions\InvalidRentalTransition;
use App\Http\Middleware\EnsureNotAdmin;
use App\Http\Middleware\EnsureNotClient;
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
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'not-admin' => EnsureNotAdmin::class,
            'not-client' => EnsureNotClient::class,
        ]);

        $middleware->prependToPriorityList(AuthenticatesRequests::class, EnsureNotAdmin::class);
        $middleware->prependToPriorityList(AuthenticatesRequests::class, EnsureNotClient::class);

        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(
            fn () => auth('admin')->check() ? route('admin.dashboard') : route('client.dashboard')
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(function (Request $request, \Throwable $e): bool {
            return $request->is('api/*') || $request->expectsJson();
        });

        $exceptions->render(function (InvalidRentalTransition $e, Request $request) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'message' => $e->getMessage(),
                ], 422);
            }

            return redirect()
                ->back()
                ->withInput()
                ->withErrors(['rental' => $e->getMessage()])
                ->with('error', $e->getMessage());
        });

        $exceptions->render(function (EquipmentUnavailable $e, Request $request) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'message' => $e->getMessage(),
                    'pins' => $e->pins(),
                ], 422);
            }

            return redirect()
                ->back()
                ->withInput()
                ->withErrors(['equipment' => $e->getMessage()])
                ->with('error', $e->getMessage());
        });
    })->create();
