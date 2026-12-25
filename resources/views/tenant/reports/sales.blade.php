@extends('layouts.tenant')
@section('title', 'Sales Report')
@section('heading', 'Sales Report')
@section('content')
@include('tenant.reports._filter')

<div class="grid grid-cols-2 xl:grid-cols-4 gap-4 mt-5">
    @foreach([
        ['Total Sales', '₹' . number_format($totalSales), $from->format('d M') . ' – ' . $to->format('d M Y')],
        ['Total Orders', number_format($totalOrders), 'bills in range'],
        ['Average Bill', '₹' . number_format($avgBill), 'per order'],
        ['Best Day', $daily->isNotEmpty() ? '₹' . number_format($daily->max('sales')) : '₹0', 'highest single day'],
    ] as [$label, $value, $hint])
        <div class="card p-5">
            <p class="kpi-label">{{ $label }}</p>
            <p class="kpi-value tabular-nums">{{ $value }}</p>
            <p class="text-xs text-slate-500 mt-1">{{ $hint }}</p>
        </div>
    @endforeach
</div>

<div class="card p-5 sm:p-6 mt-5">
    <h3 class="section-title">Daily sales</h3>
    <div class="mt-4 h-72"><canvas id="salesChart"></canvas></div>
</div>

<div class="grid md:grid-cols-2 gap-5 mt-5">
    <div class="card p-5">
        <h3 class="section-title">By order type</h3>
        <ul class="mt-3 space-y-2 text-sm">
            @forelse($byType as $type => $amount)
                <li class="flex justify-between"><span class="capitalize">{{ str_replace('_', ' ', $type) }}</span>
                    <span class="font-semibold text-slate-900 tabular-nums">₹{{ number_format($amount) }}</span></li>
            @empty <li class="text-slate-500">No orders in range.</li> @endforelse
        </ul>
    </div>
    <div class="card p-5">
        <h3 class="section-title">By payment method</h3>
        <ul class="mt-3 space-y-2 text-sm">
            @forelse($byPayment as $method => $amount)
                <li class="flex justify-between"><span class="uppercase">{{ $method }}</span>
                    <span class="font-semibold text-slate-900 tabular-nums">₹{{ number_format($amount) }}</span></li>
            @empty <li class="text-slate-500">No orders in range.</li> @endforelse
        </ul>
    </div>
</div>

<div class="card p-5 sm:p-6 mt-5">
    <h3 class="section-title mb-4">Recent orders</h3>
    <div class="overflow-x-auto"><table class="w-full text-sm min-w-[640px]">
        <thead><tr>
            <th class="th">Order</th><th class="th">Date</th><th class="th">Type</th><th class="th">Customer</th><th class="th !text-right">Total</th>
        </tr></thead>
        <tbody>
        @forelse($orders as $order)
            <tr class="transition hover:bg-slate-50">
                <td class="td font-semibold text-slate-900">{{ $order->order_no }}</td>
                <td class="td">{{ $order->created_at->format('d M, h:i A') }}</td>
                <td class="td capitalize">{{ str_replace('_', ' ', $order->type) }}</td>
                <td class="td">{{ $order->customer_name ?? 'Walk-in' }}</td>
                <td class="td text-right font-semibold text-slate-900 tabular-nums">₹{{ number_format($order->total) }}</td>
            </tr>
        @empty
            <tr><td colspan="5" class="td !py-6 text-center text-slate-500">No orders in this range.</td></tr>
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
    new Chart(document.getElementById('salesChart'), {
        type: 'bar',
        data: { labels, datasets: [{ label: 'Sales ₹', data, backgroundColor: '#4f46e5', hoverBackgroundColor: '#4338ca', borderRadius: 6 }] },
        options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } } }
    });
</script>
@endpush
