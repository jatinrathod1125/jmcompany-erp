@extends('layouts.tenant')
@section('title', 'Product Report')
@section('heading', 'Product Report')
@section('content')
@include('tenant.reports._filter')

<div class="grid lg:grid-cols-3 gap-5 mt-5">
    <div class="card p-5 lg:col-span-2">
        <h3 class="section-title">Top products by revenue</h3>
        <div class="mt-4 h-64"><canvas id="productChart"></canvas></div>
    </div>
    <div class="space-y-5">
        <div class="card p-5">
            <h3 class="section-title flex items-center gap-2"><span class="text-indigo-600">@include('partials.icon', ['name' => 'star', 'class' => 'h-5 w-5'])</span>Top 5</h3>
            <ul class="mt-3 space-y-2 text-sm">
                @forelse($top as $row)
                    <li class="flex justify-between gap-2"><span class="truncate">{{ $row['name'] }} <span class="text-slate-500">×{{ $row['qty'] }}</span></span>
                        <span class="font-semibold text-slate-900 tabular-nums">₹{{ number_format($row['revenue']) }}</span></li>
                @empty <li class="text-slate-500">No sales yet.</li> @endforelse
            </ul>
        </div>
        <div class="card p-5">
            <h3 class="section-title flex items-center gap-2"><span class="text-slate-500">@include('partials.icon', ['name' => 'clock', 'class' => 'h-5 w-5'])</span>Slow movers</h3>
            <ul class="mt-3 space-y-2 text-sm">
                @forelse($slow as $row)
                    <li class="flex justify-between gap-2"><span class="truncate">{{ $row['name'] }} <span class="text-slate-500">×{{ $row['qty'] }}</span></span>
                        <span class="font-semibold text-slate-900 tabular-nums">₹{{ number_format($row['revenue']) }}</span></li>
                @empty <li class="text-slate-500">—</li> @endforelse
            </ul>
            @if($neverSold->isNotEmpty())
                <p class="text-xs text-rose-600 font-medium mt-3">Never sold: {{ $neverSold->pluck('name')->join(', ') }}</p>
            @endif
        </div>
    </div>
</div>

<div class="card p-5 sm:p-6 mt-5">
    <h3 class="section-title mb-4">All products</h3>
    <div class="overflow-x-auto"><table class="w-full text-sm min-w-[560px]">
        <thead><tr>
            <th class="th">Product</th><th class="th !text-right">Qty sold</th>
            <th class="th !text-right">Revenue</th><th class="th !text-right">Est. profit</th>
        </tr></thead>
        <tbody>
        @forelse($rows as $row)
            <tr class="transition hover:bg-slate-50">
                <td class="td font-semibold">{{ $row['name'] }}</td>
                <td class="td text-right tabular-nums">{{ $row['qty'] }}</td>
                <td class="td text-right font-semibold text-slate-900 tabular-nums">₹{{ number_format($row['revenue']) }}</td>
                <td class="td text-right tabular-nums font-semibold {{ $row['profit'] >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                    ₹{{ number_format($row['profit']) }}</td>
            </tr>
        @empty
            <tr><td colspan="4" class="td !py-6 text-center text-slate-500">No product sales in this range.</td></tr>
        @endforelse
        </tbody>
    </table></div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
    const labels = @json($chartLabels);
    const data = @json($chartData);
    new Chart(document.getElementById('productChart'), {
        type: 'bar',
        data: { labels, datasets: [{ label: 'Revenue ₹', data, backgroundColor: '#4f46e5', hoverBackgroundColor: '#4338ca', borderRadius: 6 }] },
        options: { indexAxis: 'y', responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } } }
    });
</script>
@endpush
