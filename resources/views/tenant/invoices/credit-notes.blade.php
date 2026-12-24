@extends('layouts.tenant')
@section('title', 'Refunds')
@section('heading', '↩️ Credit Notes / Refunds')
@section('content')
<div class="grid lg:grid-cols-3 gap-5 items-start">
    <form method="POST" action="{{ route('tenant.credit-notes.store', $tenant) }}" class="card p-5">
        @csrf
        <h3 class="font-extrabold text-lg">Issue refund</h3>
        <label class="label mt-4">Invoice</label>
        <select name="invoice_id" required class="input">
            <option value="">Select invoice</option>
            @foreach($invoices as $inv)
                <option value="{{ $inv->id }}">{{ $inv->invoice_no }} · {{ $inv->customer_name ?? 'Customer' }} · ₹{{ number_format($inv->total) }}</option>
            @endforeach
        </select>
        <div class="grid grid-cols-2 gap-3 mt-3">
            <div><label class="label">Refund ₹</label><input name="amount" type="number" step="0.01" min="1" required class="input"></div>
            <div><label class="label">Method</label>
                <select name="method" class="input"><option value="cash">Cash</option><option value="upi">UPI</option><option value="card">Card</option><option value="bank">Bank</option></select></div>
        </div>
        <label class="label mt-3">Reason</label>
        <input name="reason" class="input" placeholder="e.g. item returned, wrong billing">
        <button class="btn-primary w-full mt-4">Create Credit Note</button>
    </form>

    <div class="card lg:col-span-2 overflow-hidden">
        <div class="overflow-x-auto"><table class="w-full text-sm min-w-[560px]">
            <thead><tr class="text-left text-xs uppercase tracking-wide text-slate-400 border-b border-slate-100">
                <th class="px-5 py-3">Credit Note</th><th class="px-3 py-3">Invoice</th><th class="px-3 py-3">Reason</th><th class="px-3 py-3">Method</th><th class="px-5 py-3 text-right">Refund</th></tr></thead>
            <tbody>
            @forelse($notes as $note)
                <tr class="border-b border-slate-50">
                    <td class="px-5 py-3 font-extrabold text-indigo-600">{{ $note->credit_no }}<span class="block text-xs font-normal text-slate-400">{{ $note->created_at->format('d M Y') }}</span></td>
                    <td class="px-3 py-3">{{ $note->invoice?->invoice_no ?? '—' }}</td>
                    <td class="px-3 py-3 text-slate-500">{{ $note->reason ?? '—' }}</td>
                    <td class="px-3 py-3 uppercase text-xs font-bold">{{ $note->method }}</td>
                    <td class="px-5 py-3 text-right font-extrabold text-rose-600">− ₹{{ number_format($note->amount) }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-5 py-10 text-center text-slate-500">No refunds yet. Saru chhe! 🎉</td></tr>
            @endforelse
            </tbody></table></div>
        <div class="p-4">{{ $notes->links() }}</div>
    </div>
</div>
@endsection
