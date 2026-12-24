@extends('layouts.tenant')
@section('title', 'Sales Report')
@section('heading', '📈 Sales Report (55)')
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
            <p class="text-xs font-bold uppercase tracking-wide text-slate-400">{{ $label }}</p>
            <p class="text-2xl sm:text-3xl font-extrabold mt-1.5">{{ $value }}</p>
            <p class="text-xs text-slate-500 mt-1">{{ $hint }}</p>
        </div>
    @endforeach
</div>

<div class="card p-5 sm:p-6 mt-5">
    <h3 class="font-extrabold text-lg">Daily sales</h3>
    <div class="mt-4 h-72"><canvas id="salesChart"></canvas></div>
</div>

<div class="grid md:grid-cols-2 gap-5 mt-5">
    <div class="card p-5">
        <h3 class="font-extrabold">By order type</h3>
        <ul class="mt-3 space-y-2 text-sm">
            @forelse($byType as $type => $amount)
                <li class="flex justify-between"><span class="capitalize">{{ str_replace('_', ' ', $type) }}</span>
                    <b>₹{{ number_format($amount) }}</b></li>
            @empty <li class="text-slate-500">No orders in range.</li> @endforelse
        </ul>
    </div>
    <div class="card p-5">
        <h3 class="font-extrabold">By payment method</h3>
        <ul class="mt-3 space-y-2 text-sm">
            @forelse($byPayment as $method => $amount)
                <li class="flex justify-between"><span class="uppercase">{{ $method }}</span>
                    <b>₹{{ number_format($amount) }}</b></li>
            @empty <li class="text-slate-500">No orders in range.</li> @endforelse
        </ul>
    </div>
</div>

<div class="card p-5 sm:p-6 mt-5 overflow-x-auto">
    <h3 class="font-extrabold text-lg mb-4">Recent orders</h3>
    <table class="w-full text-sm min-w-[640px]">
        <thead><tr class="text-left text-slate-400 border-b">
            <th class="py-2">Order</th><th>Date</th><th>Type</th><th>Customer</th><th class="text-right">Total</th>
        </tr></thead>
        <tbody>
        @forelse($orders as $order)
            <tr class="border-b border-slate-50">
                <td class="py-2.5 font-bold">{{ $order->order_no }}</td>
                <td>{{ $order->created_at->format('d M, h:i A') }}</td>
                <td class="capitalize">{{ str_replace('_', ' ', $order->type) }}</td>
                <td>{{ $order->customer_name ?? 'Walk-in' }}</td>
                <td class="text-right font-bold">₹{{ number_format($order->total) }}</td>
            </tr>
        @empty
            <tr><td colspan="5" class="py-6 text-center text-slate-500">No orders in this range.</td></tr>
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
    new Chart(document.getElementById('salesChart'), {
        type: 'bar',
        data: { labels, datasets: [{ label: 'Sales ₹', data, backgroundColor: 'rgba(99,102,241,.75)', borderRadius: 6 }] },
        options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } } }
    });
</script>
@endpush
