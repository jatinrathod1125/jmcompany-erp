@extends('layouts.tenant')
@section('title', 'Refunds')
@section('heading', 'Credit Notes / Refunds')
@section('content')
<div class="grid lg:grid-cols-3 gap-5 items-start">
    <form method="POST" action="{{ route('tenant.credit-notes.store', $tenant) }}" class="card p-5">
        @csrf
        <h3 class="section-title">Issue refund</h3>
        <label class="label mt-4">Invoice</label>
        <select name="invoice_id" required class="input">
            <option value="">Select invoice</option>
            @foreach($invoices as $inv)
                <option value="{{ $inv->id }}">{{ $inv->invoice_no }} · {{ $inv->customer_name ?? 'Customer' }} · ₹{{ number_format($inv->total) }}</option>
            @endforeach
        </select>
        <div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2">
            <div><label class="label">Refund ₹</label><input name="amount" type="number" step="0.01" min="1" required class="input"></div>
            <div><label class="label">Method</label>
                <select name="method" class="input"><option value="cash">Cash</option><option value="upi">UPI</option><option value="card">Card</option><option value="bank">Bank</option></select></div>
        </div>
        <label class="label mt-3">Reason</label>
        <input name="reason" class="input" placeholder="e.g. item returned, wrong billing">
        <button class="btn-primary mt-4 min-h-[44px] w-full">Create Credit Note</button>
    </form>

    <div class="card lg:col-span-2 overflow-hidden">
        <div class="overflow-x-auto"><table class="w-full text-sm min-w-[560px]">
            <thead><tr>
                <th class="th">Credit Note</th><th class="th">Invoice</th><th class="th">Reason</th><th class="th">Method</th><th class="th text-right">Refund</th></tr></thead>
            <tbody>
            @forelse($notes as $note)
                <tr class="hover:bg-slate-50">
                    <td class="td font-semibold text-indigo-600">{{ $note->credit_no }}<span class="block text-xs font-normal text-slate-400">{{ $note->created_at->format('d M Y') }}</span></td>
                    <td class="td">{{ $note->invoice?->invoice_no ?? '—' }}</td>
                    <td class="td text-slate-500">{{ $note->reason ?? '—' }}</td>
                    <td class="td"><span class="badge-slate uppercase">{{ $note->method }}</span></td>
                    <td class="td text-right font-semibold text-rose-600">− ₹{{ number_format($note->amount) }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="td py-10 text-center text-slate-500">No refunds yet. Saru chhe!</td></tr>
            @endforelse
            </tbody></table></div>
        <div class="p-4">{{ $notes->links() }}</div>
    </div>
</div>
@endsection
