@extends('layouts.tenant')
@section('title', 'Invoices')
@section('heading', 'Invoices')
@section('content')

<div class="flex flex-wrap gap-3 mb-5">
    <a href="{{ route('tenant.invoices.create', $tenant) }}" class="btn-primary min-h-[44px]">@include('partials.icon', ['name' => 'plus', 'class' => 'h-4 w-4']) New Invoice</a>
    <a href="{{ route('tenant.invoice-designer', $tenant) }}" class="btn-secondary min-h-[44px]">Invoice Designer</a>
    <a href="{{ route('tenant.dues', $tenant) }}" class="btn-secondary min-h-[44px]">Dues / Udhar</a>
    <a href="{{ route('tenant.credit-notes', $tenant) }}" class="btn-secondary min-h-[44px]">Refunds</a>
</div>

<div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
    @foreach([['Total Invoiced', '₹'.number_format($stats['total'])], ['Received', '₹'.number_format($stats['paid'])], ['Due', '₹'.number_format($stats['due'])], ['Invoices', $stats['count']]] as [$label, $value])
        <div class="card p-5"><p class="kpi-label">{{ $label }}</p>
        <p class="kpi-value {{ $label === 'Due' ? 'text-rose-600' : '' }}">{{ $value }}</p></div>
    @endforeach
</div>

@if($orders->isNotEmpty())
<div class="card p-5 mt-5">
    <h3 class="section-title">POS orders — one click invoice</h3>
    <div class="flex flex-wrap gap-2 mt-3">
        @foreach($orders as $order)
            <form method="POST" action="{{ route('tenant.invoices.from-order', [$tenant, $order]) }}">
                @csrf
                <button class="btn-secondary min-h-[44px] text-sm">{{ $order->order_no }} · ₹{{ number_format($order->total) }} @include('partials.icon', ['name' => 'arrow', 'class' => 'h-4 w-4']) Invoice</button>
            </form>
        @endforeach
    </div>
</div>
@endif

<div class="card overflow-hidden mt-5">
    <div class="overflow-x-auto"><table class="w-full text-sm min-w-[720px]">
        <thead><tr>
            <th class="th">Invoice</th><th class="th">Customer</th><th class="th">Date</th>
            <th class="th text-right">Total</th><th class="th text-right">Paid</th><th class="th">Status</th><th class="th text-right">Print</th></tr></thead>
        <tbody>
        @forelse($invoices as $inv)
            <tr class="hover:bg-slate-50">
                <td class="td font-semibold text-indigo-600">{{ $inv->invoice_no }}</td>
                <td class="td"><span class="font-semibold text-slate-900">{{ $inv->customer_name ?? $inv->customer?->name ?? 'Walk-in' }}</span>
                    <span class="block text-xs text-slate-400">{{ $inv->customer_phone }}</span></td>
                <td class="td whitespace-nowrap">{{ $inv->created_at->format('d M Y') }}</td>
                <td class="td text-right font-semibold text-slate-900">₹{{ number_format($inv->total) }}</td>
                <td class="td text-right">₹{{ number_format($inv->paid_amount) }}</td>
                <td class="td">@include('tenant.invoices._status', ['status' => $inv->status])</td>
                <td class="td whitespace-nowrap text-right">
                    <a class="inline-flex min-h-[44px] items-center font-semibold text-indigo-600 hover:underline" href="{{ route('tenant.invoices.print', [$tenant, $inv]) }}">GST PDF</a>
                    <a class="ml-3 inline-flex min-h-[44px] items-center font-semibold text-indigo-600 hover:underline" href="{{ route('tenant.invoices.thermal', [$tenant, $inv]) }}">Thermal</a>
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="td py-10 text-center text-slate-500">No invoices yet — POS order mathi banavo ke manual banavo.</td></tr>
        @endforelse
        </tbody></table></div>
    <div class="p-4">{{ $invoices->links() }}</div>
</div>
@endsection
