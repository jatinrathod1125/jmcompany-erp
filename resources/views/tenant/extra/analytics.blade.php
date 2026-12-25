@extends('layouts.tenant')
@section('title', 'Analytics')
@section('heading', 'Analytics')
@section('content')

<div class="grid grid-cols-2 xl:grid-cols-4 gap-4">
    @foreach([
        ['Sales (30 days)', '₹' . number_format($sales), ($growth >= 0 ? '+' : '-') . number_format(abs($growth), 1) . '% vs previous 30 days'],
        ['Orders', number_format($orderCount), 'last 30 days'],
        ['Average Bill', '₹' . number_format($avgBill), 'per order'],
        ['Repeat Customers', number_format($repeatCustomers), 'ordered 2+ times'],
    ] as [$label, $value, $hint])
        <div class="card p-5">
            <p class="kpi-label">{{ $label }}</p>
            <p class="kpi-value tabular-nums">{{ $value }}</p>
            <p class="text-xs text-slate-500 mt-1">{{ $hint }}</p>
        </div>
    @endforeach
</div>

<div class="card p-5 sm:p-6 mt-5">
    <h3 class="section-title">Sales trend — 30 days</h3>
    <div class="mt-4 h-72"><canvas id="trendChart"></canvas></div>
</div>

<div class="grid md:grid-cols-2 xl:grid-cols-4 gap-5 mt-5">
    @foreach([
        ['catChart', 'Sales by category'], ['payChart', 'Payment methods'],
        ['typeChart', 'Order types'], ['hourChart', 'Peak hours'],
    ] as [$id, $title])
        <div class="card p-5">
            <h3 class="section-title">{{ $title }}</h3>
            <div class="mt-4 h-52"><canvas id="{{ $id }}"></canvas></div>
        </div>
    @endforeach
</div>

<div class="grid md:grid-cols-2 gap-5 mt-5">
    <div class="card p-5">
        <h3 class="section-title">Top products</h3>
        <ul class="mt-3 space-y-2 text-sm">
            @forelse($topProducts as $name => $row)
                <li class="flex justify-between gap-2"><span class="truncate">{{ $name }} <span class="text-slate-500">×{{ $row['qty'] }}</span></span>
                    <span class="font-semibold text-slate-900 tabular-nums">₹{{ number_format($row['revenue']) }}</span></li>
            @empty <li class="text-slate-500">No sales yet.</li> @endforelse
        </ul>
    </div>
    <div class="card p-5">
        <h3 class="section-title">Top customers</h3>
        <ul class="mt-3 space-y-2 text-sm">
            @forelse($topCustomers as $customer)
                <li class="flex justify-between gap-2"><span class="truncate">{{ $customer->name }}</span>
                    <span class="font-semibold text-slate-900 tabular-nums">₹{{ number_format($customer->total_spent) }}</span></li>
            @empty <li class="text-slate-500">No customers yet.</li> @endforelse
        </ul>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
    const dailyLabels = @json($dailyLabels);
    const dailyData = @json($dailyData);
    const catLabels = @json($catLabels);
    const catData = @json($catData);
    const payLabels = @json($payLabels);
    const payData = @json($payData);
    const typeLabels = @json($typeLabels);
    const typeData = @json($typeData);
    const hourLabels = @json($hourLabels);
    const hourData = @json($hourData);
    const palette = ['#4f46e5', '#818cf8', '#0f172a', '#64748b', '#a5b4fc', '#cbd5e1'];
    const rupee = v => v >= 1000 ? '₹' + (v / 1000) + 'k' : '₹' + v;
    const axis = (fmt) => ({
        y: { beginAtZero: true, border: { display: false }, grid: { color: '#f1f5f9' },
             ticks: { color: '#94a3b8', font: { size: 11 }, maxTicksLimit: 5, precision: 0, callback: fmt } },
        x: { grid: { display: false }, border: { color: '#e2e8f0' },
             ticks: { color: '#94a3b8', font: { size: 11 }, maxTicksLimit: 8 } },
    });
    // peak hours in clock order, whatever order the query returned
    const hours = hourLabels.map((label, i) => [parseInt(label), hourData[i]]).sort((a, b) => a[0] - b[0]);

    new Chart(trendChart, { type: 'line',
        data: { labels: dailyLabels, datasets: [{ label: 'Sales', data: dailyData,
            borderColor: '#4f46e5', backgroundColor: 'rgba(79,70,229,.12)', fill: true, tension: .35,
            borderWidth: 2, pointRadius: 0, pointHoverRadius: 4 }] },
        options: { responsive: true, maintainAspectRatio: false,
            plugins: { legend: { display: false },
                tooltip: { callbacks: { label: c => ' ₹' + c.parsed.y.toLocaleString('en-IN') } } },
            scales: axis(rupee) } });
    new Chart(catChart, { type: 'doughnut',
        data: { labels: catLabels, datasets: [{ data: catData, backgroundColor: palette }] },
        options: { responsive: true, maintainAspectRatio: false } });
    new Chart(payChart, { type: 'pie',
        data: { labels: payLabels, datasets: [{ data: payData, backgroundColor: palette }] },
        options: { responsive: true, maintainAspectRatio: false } });
    new Chart(typeChart, { type: 'bar',
        data: { labels: typeLabels, datasets: [{ data: typeData, backgroundColor: '#4f46e5', borderRadius: 6, maxBarThickness: 40 }] },
        options: { responsive: true, maintainAspectRatio: false,
            plugins: { legend: { display: false } }, scales: axis(v => v) } });
    new Chart(hourChart, { type: 'bar',
        data: { labels: hours.map(h => h[0] + ':00'), datasets: [{ data: hours.map(h => h[1]), backgroundColor: '#818cf8', borderRadius: 6, maxBarThickness: 28 }] },
        options: { responsive: true, maintainAspectRatio: false,
            plugins: { legend: { display: false } }, scales: axis(v => v) } });
</script>
@endpush
