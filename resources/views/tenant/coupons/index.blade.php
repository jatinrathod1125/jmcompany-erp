@extends('layouts.tenant')
@section('title', 'Coupons')
@section('heading', 'Discounts & Coupons')
@section('content')

<div class="grid lg:grid-cols-3 gap-5">
    <form method="POST" action="{{ route('tenant.coupons.store', $tenant) }}" class="card p-5 h-fit">
        @csrf
        <h3 class="section-title">Create coupon</h3>
        <label class="label mt-4">Code</label>
        <input name="code" required class="input uppercase" placeholder="WELCOME10">
        <div class="grid grid-cols-2 gap-3 mt-3">
            <div><label class="label">Type</label>
                <select name="type" class="input"><option value="percent">% Percent</option><option value="flat">₹ Flat</option></select></div>
            <div><label class="label">Value</label>
                <input name="value" type="number" step="0.01" min="1" required class="input"></div>
            <div><label class="label">Min order ₹</label>
                <input name="min_order" type="number" step="0.01" min="0" value="0" class="input"></div>
            <div><label class="label">Max discount ₹</label>
                <input name="max_discount" type="number" step="0.01" min="0" class="input" placeholder="optional"></div>
        </div>
        <label class="label mt-3">Valid till</label>
        <input name="valid_till" type="date" class="input">
        <button class="btn-primary w-full mt-4 min-h-[44px]">Create Coupon</button>
    </form>

    <div class="lg:col-span-2 grid sm:grid-cols-2 gap-4 content-start">
        @forelse($coupons as $coupon)
            <div class="card relative p-5">
                <p class="flex items-center gap-1.5 text-[11px] font-semibold uppercase tracking-wider text-slate-500">@include('partials.icon', ['name' => 'tag', 'class' => 'h-4 w-4 text-indigo-600']) Coupon</p>
                <p class="text-2xl font-bold tracking-wide text-slate-900 mt-1">{{ $coupon->code }}</p>
                <p class="font-semibold text-indigo-700 mt-1">
                    {{ $coupon->type === 'percent' ? number_format($coupon->value) . '% OFF' : '₹' . number_format($coupon->value) . ' OFF' }}
                    @if($coupon->min_order > 0) · min ₹{{ number_format($coupon->min_order) }} @endif
                    @if($coupon->max_discount) · up to ₹{{ number_format($coupon->max_discount) }} @endif
                </p>
                <p class="text-xs text-slate-500 mt-2">
                    Used {{ $coupon->used_count }} times
                    @if($coupon->valid_till) · valid till {{ $coupon->valid_till->format('d M Y') }} @endif
                </p>
                <form method="POST" action="{{ route('tenant.coupons.destroy', [$tenant, $coupon]) }}"
                      onsubmit="return confirm('Delete coupon {{ $coupon->code }}?')" class="absolute top-4 right-4">
                    @csrf @method('DELETE')
                    <button class="min-h-[44px] min-w-[44px] text-slate-400 hover:text-rose-600 font-semibold" aria-label="Delete coupon">×</button>
                </form>
            </div>
        @empty
            <div class="card p-10 text-center text-slate-500 sm:col-span-2">No coupons yet. Try WELCOME10 — 10% off.</div>
        @endforelse
    </div>
</div>
@endsection
