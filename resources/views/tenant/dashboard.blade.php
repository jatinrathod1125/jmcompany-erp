@extends('layouts.tenant')
@section('title', 'Dashboard')
@section('heading', 'Namaste, ' . auth()->user()->name)
@section('content')

{{-- welcome banner --}}
<div class="rounded-3xl text-white p-6 sm:p-8 shadow-xl shadow-indigo-200"
     style="background: radial-gradient(600px 260px at 90% 0%, rgba(6,182,212,.55), transparent 60%), linear-gradient(120deg,#312e81,#1d4ed8 60%,#0e7490)">
    <p class="text-cyan-200 text-sm font-semibold capitalize">{{ $tenant->business_type }} workspace · /{{ $tenant->slug }}</p>
    <h2 class="text-2xl sm:text-3xl font-extrabold mt-1">{{ $tenant->name }} is live on JM Company</h2>
    <p class="text-slate-200 mt-2 max-w-2xl text-sm sm:text-base">
        All 65 modules are live now — POS, CRM, inventory, payroll, reports, analytics and your public storefront. 🎉
    </p>
    <div class="mt-5 flex flex-wrap gap-3">
        <a href="{{ route('tenant.pos', $tenant) }}" class="bg-white text-indigo-700 font-bold rounded-xl px-5 py-2.5 hover:bg-indigo-50">🧾 Open Billing</a>
        <a href="{{ route('tenant.menu-import', $tenant) }}" class="glass rounded-xl px-5 py-2.5 font-semibold hover:bg-white/15">✨ AI Menu Import</a>
        <a href="{{ route('tenant.kitchen', $tenant) }}" class="glass rounded-xl px-5 py-2.5 font-semibold hover:bg-white/15">👨‍🍳 Kitchen ({{ $kitchenPending ?? 0 }})</a>
        <a href="{{ route('tenant.invoices.index', $tenant) }}" class="glass rounded-xl px-5 py-2.5 font-semibold hover:bg-white/15">🧾 Invoices</a>
        <a href="{{ route('tenant.customers.index', $tenant) }}" class="glass rounded-xl px-5 py-2.5 font-semibold hover:bg-white/15">👥 Customers</a>
        <a href="{{ route('tenant.dues', $tenant) }}" class="glass rounded-xl px-5 py-2.5 font-semibold hover:bg-white/15">📒 Dues</a>
        <a href="{{ route('tenant.stock.index', $tenant) }}" class="glass rounded-xl px-5 py-2.5 font-semibold hover:bg-white/15">📦 Stock @if(($lowStockCount ?? 0) > 0)({{ $lowStockCount }} low ⚠️)@endif</a>
        <a href="{{ route('tenant.attendance', $tenant) }}" class="glass rounded-xl px-5 py-2.5 font-semibold hover:bg-white/15">🗓️ Attendance ({{ $presentToday ?? 0 }} present)</a>
        <a href="{{ route('tenant.payroll', $tenant) }}" class="glass rounded-xl px-5 py-2.5 font-semibold hover:bg-white/15">💰 Payroll</a>
        <a href="{{ route('tenant.analytics', $tenant) }}" class="glass rounded-xl px-5 py-2.5 font-semibold hover:bg-white/15">📊 Analytics</a>
        <a href="{{ route('tenant.reports.sales', $tenant) }}" class="glass rounded-xl px-5 py-2.5 font-semibold hover:bg-white/15">📈 Reports</a>
        <a href="{{ route('tenant.storefront', $tenant) }}" class="glass rounded-xl px-5 py-2.5 font-semibold hover:bg-white/15">🛍️ Storefront</a>
    </div>
</div>

{{-- stat cards --}}
<div class="grid grid-cols-2 xl:grid-cols-4 gap-4 mt-6">
    @foreach([
        ["Today's Sales", '₹' . number_format($todaySales), 'from demo POS data'],
        ["Today's Orders", number_format($todayOrders), 'bills generated'],
        ['Last 7 Days Sales', '₹' . number_format($weekSales), 'growing steadily'],
        ['Team Members', number_format($staffCount), $tenant->plan?->name . ' plan · max ' . ($tenant->plan?->max_users ?? 2)],
    ] as [$label, $value, $hint])
        <div class="card p-5">
            <p class="text-xs font-bold uppercase tracking-wide text-slate-400">{{ $label }}</p>
            <p class="text-2xl sm:text-3xl font-extrabold mt-1.5">{{ $value }}</p>
            <p class="text-xs text-slate-500 mt-1">{{ $hint }}</p>
        </div>
    @endforeach
</div>

<div class="grid xl:grid-cols-3 gap-5 mt-5">
    {{-- sales chart --}}
    <div class="card p-5 sm:p-6 xl:col-span-2">
        <div class="flex items-center justify-between">
            <h3 class="font-extrabold text-lg">Sales — last 7 days</h3>
            <span class="text-xs font-bold bg-emerald-50 text-emerald-600 rounded-full px-3 py-1">LIVE DEMO DATA</span>
        </div>
        <div class="mt-4 h-64"><canvas id="salesChart"></canvas></div>
    </div>

    {{-- recent activity --}}
    <div class="card p-5 sm:p-6">
        <h3 class="font-extrabold text-lg">Recent activity</h3>
        <ul class="mt-4 space-y-4">
            @forelse($activities as $activity)
                <li class="flex gap-3">
                    <span class="mt-1 h-2.5 w-2.5 rounded-full brand-gradient shrink-0"></span>
                    <span class="min-w-0">
                        <span class="block text-sm font-semibold truncate">{{ $activity->description ?? $activity->action }}</span>
                        <span class="block text-xs text-slate-400">
                            {{ $activity->user?->name ?? 'System' }} · {{ $activity->created_at->diffForHumans() }}
                        </span>
                    </span>
                </li>
            @empty
                <li class="text-sm text-slate-500">No activity yet.</li>
            @endforelse
        </ul>
    </div>
</div>

{{-- sample products --}}
<div class="card p-5 sm:p-6 mt-5">
    <div class="flex flex-wrap items-center gap-3">
        <h3 class="font-extrabold text-lg">Sample {{ ucfirst($tenant->business_type) }} products</h3>
        <span class="text-xs font-bold bg-indigo-50 text-indigo-600 rounded-full px-3 py-1">LIVE IN POS + QR MENU</span>
    </div>
    <div class="mt-4 grid sm:grid-cols-2 lg:grid-cols-5 gap-3">
        @foreach($sampleProducts as $product)
            <div class="rounded-2xl bg-slate-50 border border-slate-100 p-4">
                <div class="h-10 w-10 rounded-xl brand-gradient text-white grid place-items-center font-extrabold">
                    {{ strtoupper(substr($product['name'], 0, 1)) }}
                </div>
                <p class="mt-3 font-semibold text-sm leading-snug">{{ $product['name'] }}</p>
                <p class="text-indigo-600 font-extrabold mt-1">₹{{ number_format($product['price']) }}</p>
            </div>
        @endforeach
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
    const ctx = document.getElementById('salesChart');
    const gradient = ctx.getContext('2d').createLinearGradient(0, 0, 0, 260);
    gradient.addColorStop(0, 'rgba(79,70,229,.35)');
    gradient.addColorStop(1, 'rgba(6,182,212,.02)');
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: @json($chartLabels),
            datasets: [{
                label: 'Sales (₹)', data: @json($chartData),
                borderColor: '#4f46e5', backgroundColor: gradient, fill: true,
                tension: .45, borderWidth: 3, pointRadius: 4,
                pointBackgroundColor: '#06b6d4', pointBorderColor: '#fff', pointBorderWidth: 2,
            }],
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: { grid: { color: '#eef2ff' }, ticks: { callback: v => '₹' + v } },
                x: { grid: { display: false } },
            },
        },
    });
</script>
@endpush
