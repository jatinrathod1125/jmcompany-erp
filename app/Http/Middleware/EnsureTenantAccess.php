<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use Closure;
use Illuminate\Http\Request;

/**
 * Resolves the tenant from the URL slug (/{slug}/dashboard) and makes
 * sure the logged-in user actually belongs to that tenant. This is our
 * single-database tenant isolation: every tenant query is scoped by
 * tenant_id. (Roadmap: stancl/tenancy for database-per-tenant.)
 */
class EnsureTenantAccess
{
    public function handle(Request $request, Closure $next)
    {
        $slug = $request->route('tenant');

        $tenant = $slug instanceof Tenant
            ? $slug
            : Tenant::where('slug', $slug)->first();

        abort_if(! $tenant, 404, 'Business not found');

        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        // super admin can open any tenant, staff only their own
        if (! $user->is_super_admin && $user->tenant_id !== $tenant->id) {
            abort(403, 'You do not belong to this business.');
        }

        if ($tenant->isSuspended() && ! $user->is_super_admin && ! session('impersonator_id')) {
            return response()->view('errors.suspended', ['tenant' => $tenant], 403);
        }

        // bind resolved tenant back so controllers get a model, not slug
        $request->route()->setParameter('tenant', $tenant);
        view()->share('currentTenant', $tenant);

        // first time here? finish the setup wizard before anything else
        if (! $tenant->setup_completed_at && $user->hasRole('owner')
            && ! $request->routeIs('tenant.setup', 'tenant.setup.store')) {
            return redirect()->route('tenant.setup', $tenant);
        }

        return $next($request);
    }
}
