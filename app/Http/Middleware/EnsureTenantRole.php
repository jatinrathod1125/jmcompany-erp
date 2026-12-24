<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Simple role check: role:owner,manager
 * (Roadmap: spatie/laravel-permission for fine-grained permissions.)
 */
class EnsureTenantRole
{
    public function handle(Request $request, Closure $next, string ...$roles)
    {
        $user = $request->user();

        if ($user && ($user->is_super_admin || $user->hasRole($roles))) {
            return $next($request);
        }

        abort(403, 'Your role cannot open this page.');
    }
}
