@extends('layouts.tenant')
@section('title', 'Staff Report')
@section('heading', 'Staff Report')
@section('content')
@include('tenant.reports._filter')

<div class="card p-5 sm:p-6 mt-5">
    <h3 class="section-title">Sales by staff</h3>
    <div class="mt-4 h-64"><canvas id="staffChart"></canvas></div>
</div>

<div class="card p-5 sm:p-6 mt-5 overflow-x-auto">
    <table class="w-full text-sm min-w-[680px]">
        <thead><tr>
            <th class="th">Staff</th><th class="th">Role</th><th class="th !text-right">Orders</th>
            <th class="th !text-right">Sales</th><th class="th !text-right">Avg bill</th>
            <th class="th !text-right">Present days</th><th class="th !text-right">Salary/mo</th>
        </tr></thead>
        <tbody>
        @forelse($rows as $row)
            <tr class="transition hover:bg-slate-50">
                <td class="td font-semibold text-slate-900">{{ $row['user']->name }}</td>
                <td class="td"><span class="badge-indigo capitalize">{{ $row['user']->role }}</span></td>
                <td class="td text-right tabular-nums">{{ $row['orders'] }}</td>
                <td class="td text-right font-semibold tabular-nums text-slate-900">₹{{ number_format($row['sales']) }}</td>
                <td class="td text-right tabular-nums">₹{{ number_format($row['avgBill']) }}</td>
                <td class="td text-right tabular-nums">{{ $row['present'] }}</td>
                <td class="td text-right tabular-nums">₹{{ number_format($row['salary']) }}</td>
            </tr>
        @empty
            <tr><td colspan="7" class="td !py-8 text-center text-slate-500">No staff yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
    // highest seller first, axis always starts at zero
    const pairs = @json($chartLabels).map((label, i) => [label, Number(@json($chartData)[i] ?? 0)])
        .sort((a, b) => b[1] - a[1]);
    new Chart(document.getElementById('staffChart'), {
        type: 'bar',
        data: { labels: pairs.map(p => p[0]),
            datasets: [{ label: 'Sales', data: pairs.map(p => p[1]),
                backgroundColor: '#4f46e5', hoverBackgroundColor: '#4338ca',
                borderRadius: 6, maxBarThickness: 44 }] },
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
