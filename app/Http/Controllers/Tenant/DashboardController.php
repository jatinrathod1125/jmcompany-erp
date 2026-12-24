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

        // phase 2: once real POS orders exist, dashboard shows real numbers
        $realToday = $tenant->orders()->today()
            ->whereNotIn('status', ['held', 'cancelled']);
        $hasRealOrders = $tenant->orders()->whereNotIn('status', ['held', 'cancelled'])->exists();

        return view('tenant.dashboard', [
            'tenant' => $tenant,
            'todaySales' => $hasRealOrders ? (clone $realToday)->sum('total') : ($today?->amount ?? 0),
            'todayOrders' => $hasRealOrders ? $realToday->count() : ($today?->orders ?? 0),
            'productCount' => $tenant->products()->count(),
            'kitchenPending' => $tenant->orders()->whereIn('status', ['pending', 'preparing'])->count(),
            'weekSales' => $week->sum('amount'),
            'staffCount' => $tenant->users()->count(),
            'lowStockCount' => $tenant->products()->whereNotNull('stock_qty')->get()
                ->filter(fn ($p) => $p->stock_qty <= $p->low_stock_alert)->count(),
            'presentToday' => $tenant->attendances()->whereDate('date', today())->where('status','present')->count(),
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
