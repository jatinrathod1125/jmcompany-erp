@extends('layouts.tenant')
@section('title', 'Product Report')
@section('heading', '🏆 Product Report (56)')
@section('content')
@include('tenant.reports._filter')

<div class="grid lg:grid-cols-3 gap-5 mt-5">
    <div class="card p-5 lg:col-span-2">
        <h3 class="font-extrabold text-lg">Top products by revenue</h3>
        <div class="mt-4 h-64"><canvas id="productChart"></canvas></div>
    </div>
    <div class="space-y-5">
        <div class="card p-5">
            <h3 class="font-extrabold">⭐ Top 5</h3>
            <ul class="mt-3 space-y-2 text-sm">
                @forelse($top as $row)
                    <li class="flex justify-between gap-2"><span class="truncate">{{ $row['name'] }} <span class="text-slate-400">×{{ $row['qty'] }}</span></span>
                        <b>₹{{ number_format($row['revenue']) }}</b></li>
                @empty <li class="text-slate-500">No sales yet.</li> @endforelse
            </ul>
        </div>
        <div class="card p-5">
            <h3 class="font-extrabold">🐢 Slow movers</h3>
            <ul class="mt-3 space-y-2 text-sm">
                @forelse($slow as $row)
                    <li class="flex justify-between gap-2"><span class="truncate">{{ $row['name'] }} <span class="text-slate-400">×{{ $row['qty'] }}</span></span>
                        <b>₹{{ number_format($row['revenue']) }}</b></li>
                @empty <li class="text-slate-500">—</li> @endforelse
            </ul>
            @if($neverSold->isNotEmpty())
                <p class="text-xs text-rose-500 font-bold mt-3">Never sold: {{ $neverSold->pluck('name')->join(', ') }}</p>
            @endif
        </div>
    </div>
</div>

<div class="card p-5 sm:p-6 mt-5 overflow-x-auto">
    <h3 class="font-extrabold text-lg mb-4">All products</h3>
    <table class="w-full text-sm min-w-[560px]">
        <thead><tr class="text-left text-slate-400 border-b">
            <th class="py-2">Product</th><th class="text-right">Qty sold</th>
            <th class="text-right">Revenue</th><th class="text-right">Est. profit</th>
        </tr></thead>
        <tbody>
        @forelse($rows as $row)
            <tr class="border-b border-slate-50">
                <td class="py-2.5 font-semibold">{{ $row['name'] }}</td>
                <td class="text-right">{{ $row['qty'] }}</td>
                <td class="text-right font-bold">₹{{ number_format($row['revenue']) }}</td>
                <td class="text-right {{ $row['profit'] >= 0 ? 'text-emerald-600' : 'text-rose-600' }} font-bold">
                    ₹{{ number_format($row['profit']) }}</td>
            </tr>
        @empty
            <tr><td colspan="4" class="py-6 text-center text-slate-500">No product sales in this range.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
    const labels = @json($chartLabels);
    const data = @json($chartData);
    new Chart(document.getElementById('productChart'), {
        type: 'bar',
        data: { labels, datasets: [{ label: 'Revenue ₹', data, backgroundColor: 'rgba(6,182,212,.75)', borderRadius: 6 }] },
        options: { indexAxis: 'y', responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } } }
    });
</script>
@endpush
