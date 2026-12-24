<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\User;

class AdminController extends Controller
{
    public function dashboard()
    {
        return view('admin.dashboard', [
            'tenants' => Tenant::with('plan')->withCount('users')->latest()->get(),
            'totalTenants' => Tenant::count(),
            'activeTenants' => Tenant::where('status', 'active')->count(),
            'totalUsers' => User::where('is_super_admin', false)->count(),
            'monthlyRevenue' => Tenant::join('plans', 'plans.id', '=', 'tenants.plan_id')
                ->where('tenants.status', 'active')->sum('plans.price'),
        ]);
    }

    public function toggleStatus(Tenant $tenant)
    {
        $tenant->update([
            'status' => $tenant->isSuspended() ? 'active' : 'suspended',
        ]);
        $tenant->logActivity('admin', "Tenant marked {$tenant->status} by super admin");

        return back()->with('success', "{$tenant->name} is now {$tenant->status}.");
    }
}
