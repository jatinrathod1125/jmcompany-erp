<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Support\Modules;

class DashboardController extends Controller
{
    public function __invoke(Tenant $tenant)
    {
        $week = $tenant->salesSummaries()
            ->where('date', '>=', now()->subDays(6)->toDateString())
            ->orderBy('date')->get();

        $today = $week->last();

        return view('tenant.dashboard', [
            'tenant' => $tenant,
            'todaySales' => $today?->amount ?? 0,
            'todayOrders' => $today?->orders ?? 0,
            'weekSales' => $week->sum('amount'),
            'staffCount' => $tenant->users()->count(),
            'sampleProducts' => $tenant->settings['sample_products'] ?? [],
            'activities' => $tenant->activityLogs()->with('user')->take(6)->get(),
            'chartLabels' => $week->map(fn ($row) => $row->date->format('D d M')),
            'chartData' => $week->pluck('amount'),
            'moduleGroups' => Modules::groups(),
        ]);
    }

    // placeholder page for modules that are not built yet
    public function comingSoon(Tenant $tenant, int $module)
    {
        $info = \App\Support\Modules::find($module);
        abort_if(! $info, 404);

        return view('tenant.coming-soon', ['tenant' => $tenant, 'module' => $info]);
    }
}
