@extends('layouts.tenant')
@section('title', 'Day Close')
@section('heading', '🌙 Day Close')
@section('content')

<div class="grid lg:grid-cols-3 gap-5 items-start">
    <div class="card p-6 text-white lg:col-span-1" style="background:linear-gradient(135deg,#312e81,#1d4ed8 60%,#0e7490)">
        <p class="text-cyan-200 text-sm font-semibold">{{ now()->format('l, d M Y') }}</p>
        <h3 class="text-2xl font-extrabold mt-1">Today's summary</h3>
        <dl class="mt-5 space-y-3 text-sm">
            @foreach([['Orders', $summary['orders']], ['Total sales', '₹'.number_format($summary['total'])], ['Cash', '₹'.number_format($summary['cash'])], ['UPI', '₹'.number_format($summary['upi'])], ['Card', '₹'.number_format($summary['card'])], ['Refunds', '− ₹'.number_format($summary['refunds'])], ['Due (udhar)', '₹'.number_format($summary['due'])]] as [$k, $v])
                <div class="flex justify-between border-b border-white/15 pb-2"><dt class="text-slate-200">{{ $k }}</dt><dd class="font-extrabold">{{ $v }}</dd></div>
            @endforeach
        </dl>
        <p class="mt-4 text-sm">Expected cash in drawer<br><span class="text-3xl font-extrabold">₹{{ number_format($summary['cash']) }}</span></p>
    </div>

    <div class="lg:col-span-2 space-y-5">
        <form method="POST" action="{{ route('tenant.day-close.store', $tenant) }}" class="card p-5"
              x-data="{ actual: {{ (float) $summary['cash'] }}, expected: {{ (float) $summary['cash'] }} }">
            @csrf
            <h3 class="font-extrabold text-lg">Close register {{ $alreadyClosed ? '(already closed today — update)' : '' }}</h3>
            <div class="grid sm:grid-cols-2 gap-3 mt-4">
                <div><label class="label">Actual cash counted ₹</label>
                    <input name="actual_cash" type="number" step="0.01" min="0" required class="input" x-model.number="actual"></div>
                <div><label class="label">Difference</label>
                    <p class="input !bg-slate-50 font-extrabold" :class="actual - expected === 0 ? 'text-emerald-600' : 'text-rose-600'"
                       x-text="'₹' + (actual - expected).toLocaleString('en-IN')"></p></div>
            </div>
            <label class="label mt-3">Notes</label>
            <input name="notes" class="input" placeholder="e.g. ₹200 short, UPI pending">
            <button class="btn-primary mt-4">🌙 Close Day</button>
        </form>

        <div class="card overflow-hidden">
            <h3 class="font-extrabold text-lg p-5 pb-3">Past closings</h3>
            <div class="overflow-x-auto"><table class="w-full text-sm min-w-[560px]">
                <thead><tr class="text-left text-xs uppercase tracking-wide text-slate-400 border-y border-slate-100">
                    <th class="px-5 py-3">Date</th><th class="px-3 py-3">Orders</th><th class="px-3 py-3">Sales</th><th class="px-3 py-3">Expected</th><th class="px-3 py-3">Actual</th><th class="px-5 py-3 text-right">Diff</th></tr></thead>
                <tbody>
                @forelse($history as $h)
                    <tr class="border-b border-slate-50">
                        <td class="px-5 py-3 font-semibold">{{ $h->date->format('d M Y') }}</td>
                        <td class="px-3 py-3">{{ $h->orders_count }}</td>
                        <td class="px-3 py-3">₹{{ number_format($h->total_sales) }}</td>
                        <td class="px-3 py-3">₹{{ number_format($h->expected_cash) }}</td>
                        <td class="px-3 py-3">₹{{ number_format($h->actual_cash) }}</td>
                        <td class="px-5 py-3 text-right font-bold {{ $h->difference == 0 ? 'text-emerald-600' : 'text-rose-600' }}">₹{{ number_format($h->difference) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-5 py-8 text-center text-slate-500">No day closed yet.</td></tr>
                @endforelse
                </tbody></table></div>
        </div>
    </div>
</div>
@endsection
