@extends('layouts.tenant')
@section('title', 'Staff Report')
@section('heading', '🧑‍🤝‍🧑 Staff Report (59)')
@section('content')
@include('tenant.reports._filter')

<div class="card p-5 sm:p-6 mt-5">
    <h3 class="font-extrabold text-lg">Sales by staff</h3>
    <div class="mt-4 h-64"><canvas id="staffChart"></canvas></div>
</div>

<div class="card p-5 sm:p-6 mt-5 overflow-x-auto">
    <table class="w-full text-sm min-w-[680px]">
        <thead><tr class="text-left text-slate-400 border-b">
            <th class="py-2">Staff</th><th>Role</th><th class="text-right">Orders</th>
            <th class="text-right">Sales</th><th class="text-right">Avg bill</th>
            <th class="text-right">Present days</th><th class="text-right">Salary/mo</th>
        </tr></thead>
        <tbody>
        @forelse($rows as $row)
            <tr class="border-b border-slate-50">
                <td class="py-2.5 font-bold">{{ $row['user']->name }}</td>
                <td><span class="text-xs font-bold uppercase bg-indigo-50 text-indigo-600 rounded-full px-2.5 py-1">{{ $row['user']->role }}</span></td>
                <td class="text-right">{{ $row['orders'] }}</td>
                <td class="text-right font-bold">₹{{ number_format($row['sales']) }}</td>
                <td class="text-right">₹{{ number_format($row['avgBill']) }}</td>
                <td class="text-right">{{ $row['present'] }}</td>
                <td class="text-right">₹{{ number_format($row['salary']) }}</td>
            </tr>
        @empty
            <tr><td colspan="7" class="py-6 text-center text-slate-500">No staff yet.</td></tr>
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
    new Chart(document.getElementById('staffChart'), {
        type: 'bar',
        data: { labels, datasets: [{ label: 'Sales ₹', data, backgroundColor: 'rgba(14,116,144,.8)', borderRadius: 6 }] },
        options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } } }
    });
</script>
@endpush
