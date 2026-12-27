<?php
namespace App\Http\Middleware;
use App\Models\PlatformSetting;
use Closure;
use Illuminate\Http\Request;

/** Platform maintenance toggle (super admin > System).
 *  Super admin + login/admin routes stay reachable so it can be
 *  switched back off; everyone else gets a friendly 503 page. */
class MaintenanceMode
{
    public function handle(Request $request, Closure $next)
    {
        if (! PlatformSetting::maintenanceMode()) return $next($request);
        if ($request->user()?->is_super_admin) return $next($request);
        if ($request->is('login', 'admin', 'admin/*', 'up')) return $next($request);
        return response()->view('errors.maintenance', [
            'supportEmail' => PlatformSetting::get('support_email', 'support@jmcompany.in'),
        ], 503);
    }
}
