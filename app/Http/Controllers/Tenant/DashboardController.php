<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Tenant;
use App\Support\Modules;
use App\Support\ProductImages;

class DashboardController extends Controller
{
    public function __invoke(Tenant $tenant)
    {
        $tenant->loadMissing('plan');

        // Real sales only: every number below comes from orders.
        // The seeded sales_summaries rows are demo history and are
        // deliberately not read here any more, so a tenant with no
        // bills honestly shows zeros instead of sample figures.
        $from = now()->subDays(6)->startOfDay();
        $daily = $tenant->orders()
            ->whereNotIn('status', ['held', 'cancelled'])
            ->where('created_at', '>=', $from)
            ->selectRaw('DATE(created_at) as day, COUNT(*) as orders_count, COALESCE(SUM(total), 0) as sales')
            ->groupByRaw('DATE(created_at)')
            ->get()
            ->keyBy(fn ($row) => substr((string) $row->day, 0, 10));

        $chartLabels = [];
        $chartData = [];
        $todaySales = 0.0;
        $todayOrders = 0;
        for ($i = 6; $i >= 0; $i--) {
            $day = now()->subDays($i);
            $row = $daily->get($day->toDateString());
            $chartLabels[] = $day->format('D d M');
            $chartData[] = (float) ($row->sales ?? 0);
            if ($i === 0) {
                $todaySales = (float) ($row->sales ?? 0);
                $todayOrders = (int) ($row->orders_count ?? 0);
            }
        }

        // Top products by revenue (last 30 days), aggregated in SQL
        // instead of loading hundreds of orders into the Blade view.
        $topRows = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.tenant_id', $tenant->id)
            ->whereNotIn('orders.status', ['held', 'cancelled'])
            ->where('orders.created_at', '>=', now()->subDays(29)->startOfDay())
            ->groupBy('order_items.name', 'order_items.product_id')
            ->selectRaw('order_items.name, order_items.product_id, SUM(order_items.qty) as qty, SUM(order_items.total) as revenue')
            ->orderByDesc('revenue')
            ->take(5)
            ->get();
        $topProductImages = Product::whereIn('id', $topRows->pluck('product_id')->filter())
            ->get(['id', 'name', 'image'])->keyBy('id');
        $topProducts = $topRows->map(fn ($row) => [
            'name' => $row->name,
            'qty' => (int) $row->qty,
            'revenue' => (float) $row->revenue,
            'image' => $topProductImages->get($row->product_id)?->image_url
                ?? ProductImages::for($row->name),
        ])->values();

        $lowStockQuery = $tenant->products()
            ->whereNotNull('stock_qty')
            ->whereColumn('stock_qty', '<=', 'low_stock_alert');

        return view('tenant.dashboard', [
            'tenant' => $tenant,
            'todaySales' => $todaySales,
            'todayOrders' => $todayOrders,
            'productCount' => $tenant->products()->count(),
            'kitchenPending' => $tenant->orders()
                ->whereIn('status', ['pending', 'preparing'])->count(),
            'weekSales' => array_sum($chartData),
            'staffCount' => $tenant->users()->count(),
            'lowStockCount' => (clone $lowStockQuery)->count(),
            'lowStock' => $lowStockQuery->orderBy('stock_qty')->take(5)->get(),
            'presentToday' => $tenant->attendances()
                ->whereDate('date', today())->where('status', 'present')->count(),
            'sampleProducts' => $tenant->settings['sample_products'] ?? [],
            'activities' => $tenant->activityLogs()->with('user')->take(6)->get(),
            'topProducts' => $topProducts,
            'recentOrders' => $tenant->orders()->with('customer')
                ->withCount('items')->latest()->take(8)->get(),
            'chartLabels' => $chartLabels,
            'chartData' => $chartData,
            'moduleGroups' => Modules::groups(),
        ]);
    }

    // placeholder page for modules that are not built yet
    public function comingSoon(Tenant $tenant, int $module)
    {
        $info = Modules::find($module);
        abort_if(! $info, 404);

        return view('tenant.coming-soon', ['tenant' => $tenant, 'module' => $info]);
    }
}
