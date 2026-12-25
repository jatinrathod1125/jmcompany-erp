@extends('layouts.tenant')
@section('title', 'Dashboard')
@section('heading', 'Dashboard')
@section('content')

@php
    $firstName = explode(' ', trim(auth()->user()->name))[0];
    $greeting = now()->hour < 12 ? 'Good morning' : (now()->hour < 17 ? 'Good afternoon' : 'Good evening');
    $amounts = collect($chartData)->map(fn ($v) => (float) $v)->values();
    $yesterdaySales = $amounts->count() > 1 ? $amounts[$amounts->count() - 2] : 0;
    $salesDelta = $yesterdaySales > 0 ? ($todaySales - $yesterdaySales) / $yesterdaySales * 100 : null;
    $weekDelta = $amounts->first() > 0 ? ($amounts->last() - $amounts->first()) / $amounts->first() * 100 : null;
    $avgBill = $todayOrders > 0 ? $todaySales / $todayOrders : 0;

    // top products by revenue (last 30 days), photo from the product record
    $topProducts = $tenant->orders()
        ->whereNotIn('status', ['held', 'cancelled'])
        ->where('created_at', '>=', now()->subDays(29)->startOfDay())
        ->with('items.product')->latest()->take(200)->get()
        ->flatMap->items
        ->groupBy('name')
        ->map(fn ($g) => [
            'name' => $g->first()->name,
            'qty' => $g->sum('qty'),
            'revenue' => $g->sum('total'),
            'image' => $g->first()->product?->image_url ?? \App\Support\ProductImages::for($g->first()->name),
        ])
        ->sortByDesc('revenue')->take(5)->values();
    if ($topProducts->isEmpty()) {
        $topProducts = $tenant->products()->latest()->take(5)->get()
            ->map(fn ($p) => ['name' => $p->name, 'qty' => 0, 'revenue' => $p->price, 'image' => $p->image_url]);
    }
    $maxTopRevenue = max(1, (float) $topProducts->max('revenue'));

    $lowStock = $tenant->products()->whereNotNull('stock_qty')->get()
        ->filter(fn ($p) => $p->stock_qty <= $p->low_stock_alert)
        ->sortBy('stock_qty')->take(5)->values();

    $recentOrders = $tenant->orders()->withCount('items')->with('customer')
        ->latest()->take(8)->get();
    $statusBadges = [
        'completed' => 'badge-green', 'served' => 'badge-green', 'ready' => 'badge-indigo',
        'preparing' => 'badge-amber', 'pending' => 'badge-amber',
        'held' => 'badge-slate', 'cancelled' => 'badge-red',
    ];

    $kpis = [
        ['label' => "Today's sales", 'value' => '₹' . number_format($todaySales), 'icon' => 'wallet',
         'delta' => $salesDelta, 'hint' => 'vs yesterday'],
        ['label' => "Today's orders", 'value' => number_format($todayOrders), 'icon' => 'receipt',
         'delta' => null, 'hint' => 'avg bill ₹' . number_format($avgBill)],
        ['label' => 'Sales, last 7 days', 'value' => '₹' . number_format($weekSales), 'icon' => 'chart',
         'delta' => $weekDelta, 'hint' => '7-day trend'],
        ['label' => 'Team present today', 'value' => $presentToday . ' / ' . $staffCount, 'icon' => 'users',
         'delta' => null, 'hint' => ($tenant->plan?->name ?? 'Free') . ' plan · ' . number_format($productCount) . ' products'],
    ];
@endphp

{{-- greeting row --}}
<div class="flex flex-wrap items-end justify-between gap-3">
    <div>
        <h2 class="page-title">{{ $greeting }}, {{ $firstName }}</h2>
        <p class="mt-1 text-sm text-slate-500">
            {{ now()->format('l, d M Y') }} · {{ $tenant->name }}
            @if($kitchenPending > 0 && auth()->user()->hasPermission('kitchen.view'))
                · <a href="{{ route('tenant.kitchen', $tenant) }}" class="font-medium text-indigo-600 hover:text-indigo-700">{{ $kitchenPending }} in kitchen</a>
            @endif
        </p>
    </div>
    <div class="flex gap-2">
        @if(auth()->user()->hasPermission('menu.manage'))
        <a href="{{ route('tenant.products.create', $tenant) }}" class="btn-secondary">
            @include('partials.icon', ['name' => 'plus', 'class' => 'h-4 w-4'])
            Add product
        </a>
        @endif
        <a href="{{ route('tenant.pos', $tenant) }}" class="btn-primary">
            @include('partials.icon', ['name' => 'receipt', 'class' => 'h-4 w-4'])
            New bill
        </a>
    </div>
</div>

{{-- KPI cards --}}
<div class="mt-5 grid grid-cols-2 gap-4 xl:grid-cols-4">
    @foreach($kpis as $kpi)
        <div class="card p-4 sm:p-5">
            <div class="flex items-start justify-between gap-2">
                <p class="kpi-label">{{ $kpi['label'] }}</p>
                <span class="grid h-8 w-8 shrink-0 place-items-center rounded-lg bg-indigo-50 text-indigo-600">
                    @include('partials.icon', ['name' => $kpi['icon'], 'class' => 'h-[18px] w-[18px]'])
                </span>
            </div>
            <p class="kpi-value tabular-nums">{{ $kpi['value'] }}</p>
            <p class="mt-1.5 flex items-center gap-1.5 text-[12px] text-slate-500">
                @if($kpi['delta'] !== null)
                    <span class="{{ $kpi['delta'] >= 0 ? 'badge-green' : 'badge-red' }}">
                        {{ $kpi['delta'] >= 0 ? '+' : '' }}{{ number_format($kpi['delta'], 1) }}%
                    </span>
                @endif
                <span class="truncate">{{ $kpi['hint'] }}</span>
            </p>
        </div>
    @endforeach
</div>

{{-- chart + right column --}}
<div class="mt-4 grid gap-4 xl:grid-cols-3">
    <div class="card p-4 sm:p-5 xl:col-span-2">
        <div class="flex flex-wrap items-start justify-between gap-2">
            <div>
                <h3 class="section-title">Sales</h3>
                <p class="mt-0.5 text-[12.5px] text-slate-500">Last 7 days · ₹{{ number_format($weekSales) }} total</p>
            </div>
            @if(auth()->user()->hasPermission('reports.view'))
            <a href="{{ route('tenant.reports.sales', $tenant) }}" class="btn-secondary !px-3 !py-1.5 text-[13px]">
                View report
                @include('partials.icon', ['name' => 'arrow', 'class' => 'h-3.5 w-3.5'])
            </a>
            @endif
        </div>
        <div class="mt-4 h-[280px]"><canvas id="salesChart"></canvas></div>
    </div>

    <div class="space-y-4">
        {{-- top products --}}
        <div class="card p-4 sm:p-5">
            <div class="flex items-center justify-between">
                <h3 class="section-title">Top products</h3>
                @if(auth()->user()->hasPermission('reports.view'))<a href="{{ route('tenant.reports.products', $tenant) }}" class="text-[13px] font-medium text-indigo-600 hover:text-indigo-700">All</a>@endif
            </div>
            <ul class="mt-3 space-y-3">
                @forelse($topProducts as $product)
                    <li class="flex items-center gap-3">
                        <img src="{{ $product['image'] }}" alt="{{ $product['name'] }}" loading="lazy"
                             class="h-10 w-10 shrink-0 rounded-lg object-cover ring-1 ring-slate-200">
                        <div class="min-w-0 flex-1">
                            <div class="flex items-baseline justify-between gap-2">
                                <p class="truncate text-sm font-medium text-slate-900">{{ $product['name'] }}</p>
                                <p class="shrink-0 text-sm font-semibold tabular-nums">₹{{ number_format($product['revenue']) }}</p>
                            </div>
                            <div class="mt-1 flex items-center gap-2">
                                <div class="h-1 flex-1 overflow-hidden rounded-full bg-slate-100">
                                    <div class="h-full rounded-full bg-indigo-500" style="width: {{ max(4, round($product['revenue'] / $maxTopRevenue * 100)) }}%"></div>
                                </div>
                                <span class="shrink-0 text-[11px] tabular-nums text-slate-400">{{ $product['qty'] ? $product['qty'] . ' sold' : 'new' }}</span>
                            </div>
                        </div>
                    </li>
                @empty
                    <li class="text-sm text-slate-500">No products yet.
                        <a href="{{ route('tenant.products.create', $tenant) }}" class="font-medium text-indigo-600">Add one</a>
                    </li>
                @endforelse
            </ul>
        </div>

        {{-- low stock --}}
        <div class="card p-4 sm:p-5">
            <div class="flex items-center justify-between">
                <h3 class="section-title">Low stock</h3>
                @if($lowStockCount > 0 && auth()->user()->hasPermission('inventory.view'))
                    <span class="badge-amber">{{ $lowStockCount }} item{{ $lowStockCount > 1 ? 's' : '' }}</span>
                @else
                    <span class="badge-green">All stocked</span>
                @endif
            </div>
            <ul class="mt-3 space-y-2.5">
                @forelse($lowStock as $product)
                    <li class="flex items-center gap-3">
                        <img src="{{ $product->image_url }}" alt="{{ $product->name }}" loading="lazy"
                             class="h-9 w-9 shrink-0 rounded-lg object-cover ring-1 ring-slate-200">
                        <p class="min-w-0 flex-1 truncate text-sm font-medium text-slate-900">{{ $product->name }}</p>
                        <span class="{{ $product->stock_qty <= 0 ? 'badge-red' : 'badge-amber' }} tabular-nums">
                            {{ $product->stock_qty }} {{ $product->unit }} left
                        </span>
                    </li>
                @empty
                    <li class="flex items-center gap-2 text-sm text-slate-500">
                        <span class="text-emerald-600">@include('partials.icon', ['name' => 'check', 'class' => 'h-4 w-4'])</span>
                        Nothing below its alert level.
                    </li>
                @endforelse
            </ul>
            @if($lowStockCount > 0 && auth()->user()->hasPermission('inventory.view'))
                <a href="{{ route('tenant.low-stock', $tenant) }}" class="mt-3 inline-flex items-center gap-1 text-[13px] font-medium text-indigo-600 hover:text-indigo-700">
                    Review and reorder
                    @include('partials.icon', ['name' => 'arrow', 'class' => 'h-3.5 w-3.5'])
                </a>
            @endif
        </div>
    </div>
</div>

{{-- recent orders --}}
<div class="card mt-4 overflow-hidden">
    <div class="flex items-center justify-between px-4 py-3.5 sm:px-5">
        <div>
            <h3 class="section-title">Recent orders</h3>
            <p class="mt-0.5 text-[12.5px] text-slate-500">Latest bills across counter, takeaway and delivery</p>
        </div>
        <a href="{{ route('tenant.orders', $tenant) }}" class="btn-secondary !px-3 !py-1.5 text-[13px]">
            View all
            @include('partials.icon', ['name' => 'arrow', 'class' => 'h-3.5 w-3.5'])
        </a>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full min-w-[720px]">
            <thead>
                <tr>
                    <th class="th">Order</th>
                    <th class="th">Customer</th>
                    <th class="th">Type</th>
                    <th class="th">Payment</th>
                    <th class="th">Status</th>
                    <th class="th !text-right">Total</th>
                    <th class="th !text-right">Time</th>
                </tr>
            </thead>
            <tbody>
                @forelse($recentOrders as $order)
                    <tr class="transition hover:bg-slate-50">
                        <td class="td">
                            <span class="font-semibold text-slate-900">{{ $order->order_no ?: '#' . $order->id }}</span>
                            <span class="block text-[12px] text-slate-400">{{ $order->items_count }} item{{ $order->items_count == 1 ? '' : 's' }}</span>
                        </td>
                        <td class="td">{{ $order->customer?->name ?? $order->customer_name ?? 'Walk-in' }}</td>
                        <td class="td capitalize">{{ str_replace('_', ' ', $order->type ?? 'counter') }}</td>
                        <td class="td capitalize">{{ $order->payment_method ?: 'cash' }}</td>
                        <td class="td"><span class="{{ $statusBadges[$order->status] ?? 'badge-slate' }} capitalize">{{ $order->status }}</span></td>
                        <td class="td text-right font-semibold tabular-nums text-slate-900">₹{{ number_format($order->total) }}</td>
                        <td class="td text-right tabular-nums text-slate-500" title="{{ $order->created_at->format('d M Y, h:i A') }}">
                            {{ $order->created_at->isToday() ? $order->created_at->format('h:i A') : $order->created_at->format('d M, h:i A') }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="td !py-10 text-center">
                            <span class="mx-auto grid h-10 w-10 place-items-center rounded-lg bg-slate-100 text-slate-400">
                                @include('partials.icon', ['name' => 'receipt', 'class' => 'h-5 w-5'])
                            </span>
                            <p class="mt-3 font-medium text-slate-900">No orders yet</p>
                            <p class="mt-0.5 text-[13px] text-slate-500">Your first bill will show up here.</p>
                            <a href="{{ route('tenant.pos', $tenant) }}" class="btn-primary mt-4 !py-1.5 text-[13px]">New bill</a>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
    const salesCtx = document.getElementById('salesChart').getContext('2d');
    const salesFill = salesCtx.createLinearGradient(0, 0, 0, 280);
    salesFill.addColorStop(0, 'rgba(79,70,229,.18)');
    salesFill.addColorStop(1, 'rgba(79,70,229,0)');
    new Chart(salesCtx, {
        type: 'line',
        data: {
            labels: @json($chartLabels),
            datasets: [{
                label: 'Sales', data: @json($chartData),
                borderColor: '#4f46e5', backgroundColor: salesFill, fill: true,
                tension: .35, borderWidth: 2, pointRadius: 0, pointHoverRadius: 4,
                pointBackgroundColor: '#4f46e5', pointBorderColor: '#fff', pointBorderWidth: 2,
            }],
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: { display: false },
                tooltip: { callbacks: { label: c => ' ₹' + Number(c.parsed.y).toLocaleString('en-IN') } },
            },
            scales: {
                y: {
                    beginAtZero: true, border: { display: false },
                    grid: { color: '#f1f5f9' },
                    ticks: {
                        color: '#94a3b8', font: { size: 11 }, maxTicksLimit: 5,
                        callback: v => v >= 1000 ? '₹' + (v / 1000) + 'k' : '₹' + v,
                    },
                },
                x: { grid: { display: false }, border: { color: '#e2e8f0' }, ticks: { color: '#94a3b8', font: { size: 11 } } },
            },
        },
    });
</script>
@endpush
