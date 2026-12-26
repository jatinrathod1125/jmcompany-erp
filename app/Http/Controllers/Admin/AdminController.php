<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Plan;
use App\Models\Tenant;
use App\Models\User;

class AdminController extends Controller
{
    public function dashboard()
    {
        $tenants = Tenant::with(['plan', 'owner'])->withCount('users')->latest()->get();
        $plans = Plan::withCount('tenants')->orderBy('price')->get();

        // tenant growth for the chart: cumulative signups, last
        // 14 days - one grouped query instead of a COUNT per day
        $signupsByDay = Tenant::where('created_at', '>=', now()->subDays(13)->startOfDay())
            ->selectRaw('DATE(created_at) as day, COUNT(*) as signups')
            ->groupByRaw('DATE(created_at)')->get()
            ->mapWithKeys(fn ($row) => [substr((string) $row->day, 0, 10) => (int) $row->signups]);
        $running = Tenant::where('created_at', '<', now()->subDays(13)->startOfDay())->count();
        $growthLabels = [];
        $growthData = [];
        for ($i = 13; $i >= 0; $i--) {
            $day = now()->subDays($i);
            $running += $signupsByDay->get($day->toDateString(), 0);
            $growthLabels[] = $day->format('d M');
            $growthData[] = $running;
        }

        return view('admin.dashboard', [
            'tenants' => $tenants,
            'plans' => $plans,
            'totalTenants' => $tenants->count(),
            'activeTenants' => $tenants->where('status', 'active')->count(),
            'suspendedTenants' => $tenants->where('status', 'suspended')->count(),
            'totalUsers' => User::where('is_super_admin', false)->count(),
            'newThisWeek' => Tenant::where('created_at', '>=', now()->subDays(7))->count(),
            'monthlyRevenue' => $tenants->where('status', 'active')
                ->sum(fn ($tenant) => $tenant->plan?->price ?? 0),
            'growthLabels' => $growthLabels,
            'growthData' => $growthData,
            'planLabels' => $plans->pluck('name'),
            'planData' => $plans->pluck('tenants_count'),
            'recentSignups' => $tenants->take(5),
            'recentActivities' => ActivityLog::with(['tenant', 'user'])
                ->latest()->take(10)->get(),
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
