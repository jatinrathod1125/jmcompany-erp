@extends('layouts.tenant')
@section('title', 'Due Payments')
@section('heading', '📒 Due Payments / Udhar')
@section('content')

<div class="rounded-3xl text-white p-6 sm:p-8 shadow-xl shadow-rose-200" style="background:linear-gradient(120deg,#881337,#e11d48 60%,#f97316)">
    <p class="text-rose-100 text-sm font-semibold">Total udhar baki</p>
    <p class="text-4xl font-extrabold mt-1">₹{{ number_format($totalDue) }}</p>
    <p class="text-rose-100 text-sm mt-2">{{ $invoices->count() }} invoice pending · collect karo ane payment record karo</p>
</div>

<div class="grid md:grid-cols-2 xl:grid-cols-3 gap-4 mt-5">
    @forelse($invoices as $inv)
        <div class="card p-5">
            <div class="flex items-start justify-between gap-3">
                <div><p class="font-extrabold">{{ $inv->customer_name ?? $inv->customer?->name ?? 'Walk-in' }}</p>
                <p class="text-sm text-slate-500">{{ $inv->invoice_no }} · {{ $inv->customer_phone }}</p></div>
                @include('tenant.invoices._status', ['status' => $inv->status])
            </div>
            <p class="mt-4 text-sm text-slate-500">Total ₹{{ number_format($inv->total) }} · Paid ₹{{ number_format($inv->paid_amount) }}</p>
            <p class="text-2xl font-extrabold text-rose-600 mt-1">Due ₹{{ number_format($inv->dueAmount()) }}</p>
            @if($inv->due_date)
                <p class="text-xs mt-1 {{ $inv->due_date->isPast() ? 'text-rose-600 font-bold' : 'text-slate-400' }}">
                    Due date {{ $inv->due_date->format('d M Y') }}{{ $inv->due_date->isPast() ? ' · OVERDUE' : '' }}</p>
            @endif
            <div class="flex gap-2 mt-4">
                <a href="{{ route('tenant.payments.index', $tenant) }}" class="btn-primary flex-1 !py-2 text-sm">Collect</a>
                @if($inv->customer_phone)
                    <a target="_blank" class="btn-ghost flex-1 !py-2 text-sm"
                       href="https://wa.me/91{{ preg_replace('/\D/', '', $inv->customer_phone) }}?text={{ urlencode('Hello ' . ($inv->customer_name ?? '') . ', ' . $tenant->name . ' thi reminder: invoice ' . $inv->invoice_no . ' nu ₹' . number_format($inv->dueAmount()) . ' baki chhe. Please pay at your convenience. Thank you 🙏') }}">💬 WhatsApp</a>
                @endif
            </div>
        </div>
    @empty
        <div class="card p-10 text-center text-slate-500 md:col-span-2 xl:col-span-3">🎉 Koi udhar baki nathi! Badha payment clear.</div>
    @endforelse
</div>
@endsection
