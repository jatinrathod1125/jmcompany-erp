@extends('layouts.tenant')
@section('title', 'Payments')
@section('heading', '💳 Payments')
@section('content')

<div class="grid grid-cols-2 xl:grid-cols-4 gap-4">
    @foreach([["Today Received", '₹'.number_format($todayTotal)], ['Cash', '₹'.number_format($byMethod['cash'] ?? 0)], ['UPI', '₹'.number_format($byMethod['upi'] ?? 0)], ['Card / Bank', '₹'.number_format(($byMethod['card'] ?? 0) + ($byMethod['bank'] ?? 0))]] as [$label, $value])
        <div class="card p-5"><p class="text-xs font-bold uppercase tracking-wide text-slate-400">{{ $label }}</p>
        <p class="text-2xl sm:text-3xl font-extrabold mt-1.5">{{ $value }}</p></div>
    @endforeach
</div>

<div class="grid lg:grid-cols-3 gap-5 mt-5 items-start">
    {{-- record partial payment --}}
    <form method="POST" action="{{ route('tenant.payments.store', $tenant) }}" class="card p-5">
        @csrf
        <h3 class="font-extrabold text-lg">Record payment</h3>
        <p class="text-sm text-slate-500 mt-1">Partial payment pan chalse — baki due ma rese.</p>
        <label class="label mt-4">Against</label>
        <select id="against" class="input">
            <option value="">Select order / invoice</option>
            @foreach($dueInvoices as $inv)
                <option value="invoice:{{ $inv->id }}" data-due="{{ $inv->dueAmount() }}">{{ $inv->invoice_no }} · {{ $inv->customer_name ?? 'Customer' }} · due ₹{{ number_format($inv->dueAmount()) }}</option>
            @endforeach
            @foreach($dueOrders as $order)
                <option value="order:{{ $order->id }}" data-due="{{ $order->dueAmount() }}">{{ $order->order_no }} · {{ $order->customer_name ?? 'Walk-in' }} · due ₹{{ number_format($order->dueAmount()) }}</option>
            @endforeach
        </select>
        <input type="hidden" name="invoice_id" id="invoice_id">
        <input type="hidden" name="order_id" id="order_id">
        <div class="grid grid-cols-2 gap-3 mt-3">
            <div><label class="label">Amount ₹</label><input name="amount" id="amount" type="number" step="0.01" min="1" required class="input"></div>
            <div><label class="label">Method</label>
                <select name="method" class="input"><option value="cash">Cash</option><option value="upi">UPI</option><option value="card">Card</option><option value="bank">Bank</option></select></div>
        </div>
        <label class="label mt-3">Reference (UPI txn id)</label>
        <input name="reference" class="input" placeholder="optional">
        <button class="btn-primary w-full mt-4">Save Payment</button>
        <a href="{{ route('tenant.day-close', $tenant) }}" class="btn-ghost w-full mt-2">🌙 Day Close</a>
    </form>

    <div class="card lg:col-span-2 overflow-hidden">
        <h3 class="font-extrabold text-lg p-5 pb-3">Recent payments</h3>
        <div class="overflow-x-auto"><table class="w-full text-sm min-w-[560px]">
            <thead><tr class="text-left text-xs uppercase tracking-wide text-slate-400 border-y border-slate-100">
                <th class="px-5 py-3">Date</th><th class="px-3 py-3">Customer</th><th class="px-3 py-3">Against</th><th class="px-3 py-3">Method</th><th class="px-5 py-3 text-right">Amount</th></tr></thead>
            <tbody>
            @forelse($payments as $p)
                <tr class="border-b border-slate-50 hover:bg-slate-50">
                    <td class="px-5 py-3 whitespace-nowrap">{{ $p->created_at->format('d M, h:i A') }}</td>
                    <td class="px-3 py-3 font-semibold">{{ $p->customer?->name ?? 'Walk-in' }}</td>
                    <td class="px-3 py-3 text-slate-500">{{ $p->order?->order_no ?? '—' }}</td>
                    <td class="px-3 py-3"><span class="text-xs font-bold uppercase bg-indigo-50 text-indigo-600 rounded-full px-2.5 py-1">{{ $p->method }}</span></td>
                    <td class="px-5 py-3 text-right font-extrabold text-emerald-600">₹{{ number_format($p->amount) }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-5 py-10 text-center text-slate-500">No payments yet.</td></tr>
            @endforelse
            </tbody></table></div>
        <div class="p-4">{{ $payments->links() }}</div>
    </div>
</div>
@endsection
@push('scripts')<script>
$('#against').on('change', function () {
    const [type, id] = ($(this).val() || ':').split(':');
    $('#invoice_id').val(type === 'invoice' ? id : '');
    $('#order_id').val(type === 'order' ? id : '');
    $('#amount').val($(this).find(':selected').data('due') || '');
});
</script>@endpush
