<?php

use App\Http\Middleware\EnsureSuperAdmin;
use App\Http\Middleware\MaintenanceMode;
use App\Http\Middleware\EnsureTenantAccess;
use App\Http\Middleware\EnsurePermission;
use App\Http\Middleware\EnsureTenantRole;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->trustProxies(at: '*');
        $middleware->web(append: [MaintenanceMode::class]);
        // our own small middleware, registered with short names for routes
        $middleware->alias([
            'tenant' => EnsureTenantAccess::class,
            'role' => EnsureTenantRole::class,
            'permission' => EnsurePermission::class,
            'superadmin' => EnsureSuperAdmin::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // A stale page (open across a redeploy / session expiry) POSTs
        // an old CSRF token and Laravel answers 419 "Page Expired".
        // Instead of that dead end, send the user to a fresh form with
        // a new token; one more click then works. This is only a
        // safety net: the real fix is a stable APP_KEY (see
        // Dockerfile.vercel / README), otherwise cookie sessions
        // cannot be decrypted by the next instance at all.
        $exceptions->render(function (TokenMismatchException $e, Request $request) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Session expired. Please refresh and try again.'], 419);
            }

            $message = 'Your session expired. Please try again.';

            // auth forms: land on a fresh copy of the same form
            return match ($request->path()) {
                'demo-login', 'login' => redirect()->route('login')->with('error', $message),
                'register' => redirect()->route('register')->with('error', $message),
                default => redirect()->back(fallback: route('landing'))->with('error', $message),
            };
        });
    })->create();
