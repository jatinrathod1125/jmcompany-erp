@extends('layouts.tenant')
@section('title', 'Invoices')
@section('heading', '🧾 Invoices')
@section('content')

<div class="flex flex-wrap gap-3 mb-5">
    <a href="{{ route('tenant.invoices.create', $tenant) }}" class="btn-primary">+ New Invoice</a>
    <a href="{{ route('tenant.invoice-designer', $tenant) }}" class="btn-ghost">🎨 Invoice Designer</a>
    <a href="{{ route('tenant.dues', $tenant) }}" class="btn-ghost">📒 Dues / Udhar</a>
    <a href="{{ route('tenant.credit-notes', $tenant) }}" class="btn-ghost">↩️ Refunds</a>
</div>

<div class="grid grid-cols-2 xl:grid-cols-4 gap-4">
    @foreach([['Total Invoiced', '₹'.number_format($stats['total'])], ['Received', '₹'.number_format($stats['paid'])], ['Due', '₹'.number_format($stats['due'])], ['Invoices', $stats['count']]] as [$label, $value])
        <div class="card p-5"><p class="text-xs font-bold uppercase tracking-wide text-slate-400">{{ $label }}</p>
        <p class="text-2xl sm:text-3xl font-extrabold mt-1.5 {{ $label === 'Due' ? 'text-rose-600' : '' }}">{{ $value }}</p></div>
    @endforeach
</div>

@if($orders->isNotEmpty())
<div class="card p-5 mt-5">
    <h3 class="font-extrabold">POS orders — one click invoice</h3>
    <div class="flex flex-wrap gap-2 mt-3">
        @foreach($orders as $order)
            <form method="POST" action="{{ route('tenant.invoices.from-order', [$tenant, $order]) }}">
                @csrf
                <button class="btn-ghost !py-2 text-sm">{{ $order->order_no }} · ₹{{ number_format($order->total) }} → Invoice</button>
            </form>
        @endforeach
    </div>
</div>
@endif

<div class="card overflow-hidden mt-5">
    <div class="overflow-x-auto"><table class="w-full text-sm min-w-[720px]">
        <thead><tr class="text-left text-xs uppercase tracking-wide text-slate-400 border-b border-slate-100">
            <th class="px-5 py-3">Invoice</th><th class="px-3 py-3">Customer</th><th class="px-3 py-3">Date</th>
            <th class="px-3 py-3 text-right">Total</th><th class="px-3 py-3 text-right">Paid</th><th class="px-3 py-3">Status</th><th class="px-5 py-3 text-right">Print</th></tr></thead>
        <tbody>
        @forelse($invoices as $inv)
            <tr class="border-b border-slate-50 hover:bg-slate-50">
                <td class="px-5 py-3 font-extrabold text-indigo-600">{{ $inv->invoice_no }}</td>
                <td class="px-3 py-3"><span class="font-semibold">{{ $inv->customer_name ?? $inv->customer?->name ?? 'Walk-in' }}</span>
                    <span class="block text-xs text-slate-400">{{ $inv->customer_phone }}</span></td>
                <td class="px-3 py-3 whitespace-nowrap">{{ $inv->created_at->format('d M Y') }}</td>
                <td class="px-3 py-3 text-right font-bold">₹{{ number_format($inv->total) }}</td>
                <td class="px-3 py-3 text-right">₹{{ number_format($inv->paid_amount) }}</td>
                <td class="px-3 py-3">@include('tenant.invoices._status', ['status' => $inv->status])</td>
                <td class="px-5 py-3 text-right whitespace-nowrap">
                    <a class="font-bold text-indigo-600 hover:underline" href="{{ route('tenant.invoices.print', [$tenant, $inv]) }}">GST PDF</a>
                    <a class="font-bold text-cyan-600 hover:underline ml-3" href="{{ route('tenant.invoices.thermal', [$tenant, $inv]) }}">Thermal</a>
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="px-5 py-10 text-center text-slate-500">No invoices yet — POS order mathi banavo ke manual banavo.</td></tr>
        @endforelse
        </tbody></table></div>
    <div class="p-4">{{ $invoices->links() }}</div>
</div>
@endsection
