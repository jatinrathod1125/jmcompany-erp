<?php

namespace App\Http\Controllers;

use App\Models\Plan;
use App\Models\Tenant;
use App\Support\Modules;

class LandingController extends Controller
{
    public function __invoke()
    {
        return view('landing', [
            'plans' => Plan::orderBy('price')->get(),
            'demoTenants' => Tenant::where('status', 'active')
                ->whereNotNull('setup_completed_at')->latest()->take(3)->get(),
            'moduleGroups' => Modules::groups(),
        ]);
    }
}
