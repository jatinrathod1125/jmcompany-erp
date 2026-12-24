@extends('layouts.tenant')
@section('title', 'Subscription')
@section('heading', 'Subscription')
@section('content')

<div class="rounded-3xl text-white p-6 sm:p-8 shadow-xl shadow-indigo-200"
     style="background: radial-gradient(600px 260px at 90% 0%, rgba(6,182,212,.55), transparent 60%), linear-gradient(120deg,#312e81,#1d4ed8 60%,#0e7490)">
    <p class="text-cyan-200 text-sm font-semibold">Current plan</p>
    <h2 class="text-3xl font-extrabold mt-1">{{ $tenant->plan?->name ?? 'Free' }}
        <span class="text-lg text-cyan-200">₹{{ number_format($tenant->plan?->price ?? 0) }}/month</span></h2>
    @if($tenant->trial_ends_at && $tenant->trial_ends_at->isFuture())
        <p class="text-slate-200 text-sm mt-2">Growth trial active till {{ $tenant->trial_ends_at->format('d M Y') }}</p>
    @endif
    <div class="grid sm:grid-cols-2 gap-4 mt-6 max-w-xl">
        @foreach([
            ['Users', $userCount, $tenant->plan?->max_users ?? 2],
            ['Products', $productCount, $tenant->plan?->max_products ?? 100],
        ] as [$label, $used, $limit])
            <div class="glass rounded-2xl p-4">
                <p class="text-xs text-slate-300 font-semibold uppercase tracking-wide">{{ $label }}</p>
                <p class="font-extrabold text-xl mt-1">{{ $used }} <span class="text-slate-300 text-sm">/ {{ number_format($limit) }}</span></p>
                <div class="h-2 rounded-full bg-white/15 mt-2 overflow-hidden">
                    <div class="h-full rounded-full bg-cyan-300" style="width: {{ min(100, $limit ? $used / $limit * 100 : 0) }}%"></div>
                </div>
            </div>
        @endforeach
    </div>
</div>

<div class="grid md:grid-cols-3 gap-5 mt-6">
    @foreach($plans as $plan)
        <div class="card p-6 flex flex-col {{ $tenant->plan_id === $plan->id ? 'ring-2 ring-indigo-500 shadow-lg' : '' }}">
            <h3 class="font-extrabold text-lg">{{ $plan->name }}</h3>
            <p class="mt-1"><span class="text-3xl font-extrabold">₹{{ number_format($plan->price) }}</span>
                <span class="text-slate-500 text-sm">/month</span></p>
            <ul class="mt-4 space-y-2 text-sm text-slate-600 flex-1">
                @foreach($plan->features ?? [] as $feature)
                    <li>✓ {{ $feature }}</li>
                @endforeach
            </ul>
            @if($tenant->plan_id === $plan->id)
                <button disabled class="btn-ghost w-full mt-6 opacity-60">Current Plan</button>
            @else
                <form method="POST" action="{{ route('tenant.subscription.upgrade', $tenant) }}" class="mt-6"
                      data-confirm="Switch to {{ $plan->name }} plan? (Demo payment)">
                    @csrf
                    <input type="hidden" name="plan" value="{{ $plan->slug }}">
                    <button class="btn-primary w-full">Switch to {{ $plan->name }}</button>
                </form>
            @endif
        </div>
    @endforeach
</div>
<p class="text-xs text-slate-400 mt-4">Demo mode: plan switch is instant, no real payment is taken. Razorpay checkout plugs in here later.</p>
@endsection
