@extends('layouts.tenant')
@section('title', 'Day Close')
@section('heading', 'Day Close')
@section('content')

<div class="grid lg:grid-cols-3 gap-5 items-start">
    <div class="card p-6 lg:col-span-1">
        <p class="kpi-label">{{ now()->format('l, d M Y') }}</p>
        <h3 class="section-title mt-1">Today's summary</h3>
        <dl class="mt-5 space-y-3 text-sm">
            @foreach([['Orders', $summary['orders']], ['Total sales', '₹'.number_format($summary['total'])], ['Cash', '₹'.number_format($summary['cash'])], ['UPI', '₹'.number_format($summary['upi'])], ['Card', '₹'.number_format($summary['card'])], ['Refunds', '− ₹'.number_format($summary['refunds'])], ['Due (udhar)', '₹'.number_format($summary['due'])]] as [$k, $v])
                <div class="flex justify-between border-b border-slate-100 pb-2"><dt class="text-slate-500">{{ $k }}</dt><dd class="font-semibold text-slate-900">{{ $v }}</dd></div>
            @endforeach
        </dl>
        <p class="mt-4"><span class="kpi-label">Expected cash in drawer (cash received − cash refunds)</span><br><span class="kpi-value">₹{{ number_format($summary['expected_cash']) }}</span></p>
    </div>

    <div class="lg:col-span-2 space-y-5">
        <form method="POST" action="{{ route('tenant.day-close.store', $tenant) }}" class="card p-5"
              x-data="{ actual: {{ (float) $summary['expected_cash'] }}, expected: {{ (float) $summary['expected_cash'] }} }">
            @csrf
            <h3 class="section-title">Close register {{ $alreadyClosed ? '(already closed today — update)' : '' }}</h3>
            <div class="grid sm:grid-cols-2 gap-3 mt-4">
                <div><label class="label">Actual cash counted ₹</label>
                    <input name="actual_cash" type="number" step="0.01" min="0" required class="input" x-model.number="actual"></div>
                <div><label class="label">Difference</label>
                    <p class="input !bg-slate-50 font-bold" :class="actual - expected === 0 ? 'text-emerald-600' : 'text-rose-600'"
                       x-text="'₹' + (actual - expected).toLocaleString('en-IN')"></p></div>
            </div>
            <label class="label mt-3">Notes</label>
            <input name="notes" class="input" placeholder="e.g. ₹200 short, UPI pending">
            <button class="btn-primary mt-4 min-h-[44px] w-full sm:w-auto">@include('partials.icon', ['name' => 'check', 'class' => 'h-4 w-4']) Close Day</button>
        </form>

        <div class="card overflow-hidden">
            <h3 class="section-title p-5 pb-3">Past closings</h3>
            <div class="overflow-x-auto"><table class="w-full text-sm min-w-[560px]">
                <thead><tr>
                    <th class="th">Date</th><th class="th">Orders</th><th class="th">Sales</th><th class="th">Expected</th><th class="th">Actual</th><th class="th text-right">Diff</th></tr></thead>
                <tbody>
                @forelse($history as $h)
                    <tr class="hover:bg-slate-50">
                        <td class="td font-semibold text-slate-900">{{ $h->date->format('d M Y') }}</td>
                        <td class="td">{{ $h->orders_count }}</td>
                        <td class="td">₹{{ number_format($h->total_sales) }}</td>
                        <td class="td">₹{{ number_format($h->expected_cash) }}</td>
                        <td class="td">₹{{ number_format($h->actual_cash) }}</td>
                        <td class="td text-right font-semibold {{ $h->difference == 0 ? 'text-emerald-700' : 'text-rose-600' }}">₹{{ number_format($h->difference) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="td py-8 text-center text-slate-500">No day closed yet.</td></tr>
                @endforelse
                </tbody></table></div>
        </div>
    </div>
</div>
@endsection
