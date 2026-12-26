<?php

namespace App\Http\Controllers;

use App\Models\Plan;
use App\Models\Tenant;
use App\Support\Modules;
use Illuminate\Support\Facades\Cache;

class LandingController extends Controller
{
    public function __invoke()
    {
        return view('landing', [
            // Plans change rarely; Plan model forgets this key on
            // save/delete, the TTL is just a backstop. With the
            // default array store this is per-request only - see
            // CACHE_STORE note in .env.example for a shared store.
            'plans' => Cache::remember('jm.plans.all', now()->addHour(),
                fn () => Plan::orderBy('price')->get()),
            // Landing "demo workspaces" strip: only the two seeded
            // demo tenants, Tea Post Cafe first. Short TTL so a
            // suspended/renamed demo tenant drops off quickly.
            'demoTenants' => Cache::remember('jm.landing.demo_tenants.v2', now()->addMinutes(5),
                fn () => Tenant::where('status', 'active')
                    ->whereIn('slug', ['tea-post-cafe', 'jm-salon'])
                    ->whereNotNull('setup_completed_at')
                    ->orderByRaw("CASE slug WHEN 'tea-post-cafe' THEN 0 ELSE 1 END")
                    ->take(2)->get()),
            'moduleGroups' => Modules::groups(),
        ]);
    }
}
