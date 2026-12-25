<?php

namespace App\Http\Middleware;

use App\Support\Permissions;
use Closure;
use Illuminate\Http\Request;

/**
 * Permission check from the matrix in App\Support\Permissions:
 *   permission:payroll.pay
 * Super admin bypasses, same as the old role middleware.
 */
class EnsurePermission
{
    public function handle(Request $request, Closure $next, string $permission)
    {
        $user = $request->user();

        if ($user && ($user->is_super_admin || Permissions::can($user->role, $permission))) {
            return $next($request);
        }

        abort(403, 'Your role cannot open this page.');
    }
}
