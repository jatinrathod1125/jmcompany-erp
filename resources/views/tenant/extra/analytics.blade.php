@extends('layouts.tenant')
@section('title', 'Analytics')
@section('heading', '📊 Analytics (61)')
@section('content')

<div class="grid grid-cols-2 xl:grid-cols-4 gap-4">
    @foreach([
        ['Sales (30 days)', '₹' . number_format($sales), ($growth >= 0 ? '▲ ' : '▼ ') . number_format(abs($growth), 1) . '% vs previous 30 days'],
        ['Orders', number_format($orderCount), 'last 30 days'],
        ['Average Bill', '₹' . number_format($avgBill), 'per order'],
        ['Repeat Customers', number_format($repeatCustomers), 'ordered 2+ times'],
    ] as [$label, $value, $hint])
        <div class="card p-5">
            <p class="text-xs font-bold uppercase tracking-wide text-slate-400">{{ $label }}</p>
            <p class="text-2xl sm:text-3xl font-extrabold mt-1.5">{{ $value }}</p>
            <p class="text-xs text-slate-500 mt-1">{{ $hint }}</p>
        </div>
    @endforeach
</div>

<div class="card p-5 sm:p-6 mt-5">
    <h3 class="font-extrabold text-lg">Sales trend — 30 days</h3>
    <div class="mt-4 h-72"><canvas id="trendChart"></canvas></div>
</div>

<div class="grid md:grid-cols-2 xl:grid-cols-4 gap-5 mt-5">
    @foreach([
        ['catChart', 'Sales by category'], ['payChart', 'Payment methods'],
        ['typeChart', 'Order types'], ['hourChart', 'Peak hours'],
    ] as [$id, $title])
        <div class="card p-5">
            <h3 class="font-extrabold">{{ $title }}</h3>
            <div class="mt-4 h-52"><canvas id="{{ $id }}"></canvas></div>
        </div>
    @endforeach
</div>

<div class="grid md:grid-cols-2 gap-5 mt-5">
    <div class="card p-5">
        <h3 class="font-extrabold">🏆 Top products</h3>
        <ul class="mt-3 space-y-2 text-sm">
            @forelse($topProducts as $name => $row)
                <li class="flex justify-between gap-2"><span class="truncate">{{ $name }} <span class="text-slate-400">×{{ $row['qty'] }}</span></span>
                    <b>₹{{ number_format($row['revenue']) }}</b></li>
            @empty <li class="text-slate-500">No sales yet.</li> @endforelse
        </ul>
    </div>
    <div class="card p-5">
        <h3 class="font-extrabold">👑 Top customers</h3>
        <ul class="mt-3 space-y-2 text-sm">
            @forelse($topCustomers as $customer)
                <li class="flex justify-between gap-2"><span class="truncate">{{ $customer->name }}</span>
                    <b>₹{{ number_format($customer->total_spent) }}</b></li>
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
    const palette = ['#4f46e5', '#06b6d4', '#0e7490', '#f59e0b', '#ec4899', '#10b981'];

    new Chart(trendChart, { type: 'line',
        data: { labels: dailyLabels, datasets: [{ label: 'Sales ₹', data: dailyData,
            borderColor: '#4f46e5', backgroundColor: 'rgba(99,102,241,.15)', fill: true, tension: .35 }] },
        options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } } } });
    new Chart(catChart, { type: 'doughnut',
        data: { labels: catLabels, datasets: [{ data: catData, backgroundColor: palette }] },
        options: { responsive: true, maintainAspectRatio: false } });
    new Chart(payChart, { type: 'pie',
        data: { labels: payLabels, datasets: [{ data: payData, backgroundColor: palette }] },
        options: { responsive: true, maintainAspectRatio: false } });
    new Chart(typeChart, { type: 'bar',
        data: { labels: typeLabels, datasets: [{ data: typeData, backgroundColor: '#06b6d4', borderRadius: 6 }] },
        options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } } } });
    new Chart(hourChart, { type: 'bar',
        data: { labels: hourLabels, datasets: [{ data: hourData, backgroundColor: '#f59e0b', borderRadius: 6 }] },
        options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } } } });
</script>
@endpush
