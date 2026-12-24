@extends('layouts.tenant')
@section('title', 'Profit / Loss')
@section('heading', '💹 Profit / Loss (58)')
@section('content')
@include('tenant.reports._filter')

<div class="rounded-3xl text-white p-6 sm:p-8 mt-5 shadow-xl shadow-indigo-200"
     style="background: linear-gradient(120deg,#312e81,#1d4ed8 60%,#0e7490)">
    <p class="text-cyan-200 text-sm font-semibold">Net profit · {{ $from->format('d M') }} – {{ $to->format('d M Y') }}</p>
    <p class="text-4xl sm:text-5xl font-extrabold mt-2 {{ $net < 0 ? 'text-rose-300' : '' }}">
        {{ $net < 0 ? '−' : '' }}₹{{ number_format(abs($net)) }}</p>
    <p class="text-slate-200 mt-2 text-sm">Margin {{ number_format($margin, 1) }}% on ₹{{ number_format($revenue) }} revenue</p>
</div>

<div class="grid lg:grid-cols-2 gap-5 mt-5">
    <div class="card p-5 sm:p-6">
        <h3 class="font-extrabold text-lg mb-4">Statement</h3>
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
                <div class="flex justify-between {{ $bold ? 'border-t border-slate-100 pt-3 font-extrabold text-base' : '' }}">
                    <dt class="{{ $bold ? '' : 'text-slate-500' }}">{{ $label }}</dt>
                    <dd class="{{ $amount < 0 ? 'text-rose-600' : 'text-emerald-600' }}">
                        {{ $amount < 0 ? '−' : '' }}₹{{ number_format(abs($amount)) }}</dd>
                </div>
            @endforeach
        </dl>
        <p class="text-xs text-slate-400 mt-4">
            Purchases received in range: ₹{{ number_format($purchases) }} (stock, not counted as expense).
            COGS uses product cost price, 60% fallback where not set.
        </p>
    </div>
    <div class="card p-5 sm:p-6">
        <h3 class="font-extrabold text-lg">Monthly sales</h3>
        <div class="mt-4 h-64"><canvas id="plChart"></canvas></div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
    const labels = @json($chartLabels);
    const data = @json($chartData);
    new Chart(document.getElementById('plChart'), {
        type: 'line',
        data: { labels, datasets: [{ label: 'Sales ₹', data, borderColor: '#4f46e5',
            backgroundColor: 'rgba(99,102,241,.15)', fill: true, tension: .35 }] },
        options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } } }
    });
</script>
@endpush
