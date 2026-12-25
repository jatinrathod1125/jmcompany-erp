@extends('layouts.tenant')
@section('title', 'Profit / Loss')
@section('heading', 'Profit / Loss')
@section('content')
@include('tenant.reports._filter')

<div class="card mt-4 p-5 sm:p-6">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <p class="kpi-label">Net profit · {{ $from->format('d M') }} – {{ $to->format('d M Y') }}</p>
            <p class="mt-1 text-4xl font-bold tracking-tight tabular-nums {{ $net < 0 ? 'text-rose-600' : 'text-slate-900' }}">
                {{ $net < 0 ? '−' : '' }}₹{{ number_format(abs($net)) }}</p>
        </div>
        <span class="{{ $net < 0 ? 'badge-red' : 'badge-green' }}">{{ number_format($margin, 1) }}% margin</span>
    </div>
    <p class="mt-2 text-sm text-slate-500">On ₹{{ number_format($revenue) }} revenue after COGS, payroll, wastage and refunds.</p>
</div>

<div class="grid lg:grid-cols-2 gap-5 mt-5">
    <div class="card p-5 sm:p-6">
        <h3 class="section-title mb-4">Statement</h3>
        <dl class="space-y-3 text-sm">
            @foreach([
                ['Revenue (excl. tax, after discount)', $revenue, false],
                ['Cost of goods sold', -$cogs, false],
                ['Gross profit', $gross, true],
                ['Staff payroll', -$payroll, false],
                ['Wastage loss', -$wastage, false],
                ['Refunds / credit notes', -$refunds, false],
                ['Net profit', $net, true],
            ] as [$label, $amount, $bold])
                <div class="flex justify-between {{ $bold ? 'border-t border-slate-200 pt-3 font-semibold text-base text-slate-900' : '' }}">
                    <dt class="{{ $bold ? '' : 'text-slate-500' }}">{{ $label }}</dt>
                    <dd class="{{ $amount < 0 ? 'text-rose-600' : 'text-emerald-600' }}">
                        {{ $amount < 0 ? '−' : '' }}₹{{ number_format(abs($amount)) }}</dd>
                </div>
            @endforeach
        </dl>
        <p class="text-xs text-slate-500 mt-4">
            Purchases received in range: ₹{{ number_format($purchases) }} (stock, not counted as expense).
            COGS uses product cost price, 60% fallback where not set.
        </p>
    </div>
    <div class="card p-5 sm:p-6">
        <h3 class="section-title">Monthly sales</h3>
        <div class="mt-4 h-64"><canvas id="plChart"></canvas></div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
    // months in chronological order (groupBy order is not guaranteed)
    const months = @json($chartLabels).map((label, i) => [label, Number(@json($chartData)[i] ?? 0)])
        .sort((a, b) => new Date('1 ' + a[0]) - new Date('1 ' + b[0]));
    new Chart(document.getElementById('plChart'), {
        type: 'line',
        data: { labels: months.map(m => m[0]),
            datasets: [{ label: 'Sales', data: months.map(m => m[1]), borderColor: '#4f46e5',
                backgroundColor: 'rgba(79,70,229,.12)', fill: true, tension: .35,
                borderWidth: 2, pointRadius: 0, pointHoverRadius: 4 }] },
        options: { responsive: true, maintainAspectRatio: false,
            plugins: { legend: { display: false },
                tooltip: { callbacks: { label: c => ' ₹' + c.parsed.y.toLocaleString('en-IN') } } },
            scales: {
                y: { beginAtZero: true, border: { display: false }, grid: { color: '#f1f5f9' },
                     ticks: { color: '#94a3b8', font: { size: 11 }, maxTicksLimit: 5,
                              callback: v => v >= 1000 ? '₹' + (v / 1000) + 'k' : '₹' + v } },
                x: { grid: { display: false }, border: { color: '#e2e8f0' },
                     ticks: { color: '#94a3b8', font: { size: 11 } } },
            } }
    });
</script>
@endpush
