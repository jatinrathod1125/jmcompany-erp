@extends('layouts.tenant')
@section('title', 'Subscription')
@section('heading', 'Subscription')
@section('content')

<div class="card p-5 sm:p-6">
    <p class="kpi-label">Current plan</p>
    <h2 class="mt-1 text-2xl font-bold tracking-tight text-slate-900">{{ $tenant->plan?->name ?? 'Free' }}
        <span class="text-base font-semibold text-slate-500">₹{{ number_format($tenant->plan?->price ?? 0) }}/month</span></h2>
    @if($tenant->trial_ends_at && $tenant->trial_ends_at->isFuture())
        <p class="mt-2"><span class="badge-amber">Growth trial active till {{ $tenant->trial_ends_at->format('d M Y') }}</span></p>
    @endif
    <div class="grid sm:grid-cols-2 gap-4 mt-6 max-w-xl">
        @foreach([
            ['Users', $userCount, $tenant->plan?->max_users ?? 2],
            ['Products', $productCount, $tenant->plan?->max_products ?? 100],
        ] as [$label, $used, $limit])
            <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                <p class="kpi-label">{{ $label }}</p>
                <p class="mt-1 text-xl font-bold text-slate-900">{{ $used }} <span class="text-sm font-medium text-slate-500">/ {{ number_format($limit) }}</span></p>
                <div class="mt-2 h-2 overflow-hidden rounded-full bg-slate-200">
                    <div class="h-full rounded-full bg-indigo-600" style="width: {{ min(100, $limit ? $used / $limit * 100 : 0) }}%"></div>
                </div>
            </div>
        @endforeach
    </div>
</div>

<div class="grid md:grid-cols-3 gap-5 mt-6">
    @foreach($plans as $plan)
        <div class="card flex flex-col p-5 sm:p-6 {{ $tenant->plan_id === $plan->id ? 'ring-2 ring-indigo-600' : '' }}">
            <div class="flex items-center justify-between gap-3"><h3 class="section-title">{{ $plan->name }}</h3>@if($tenant->plan_id === $plan->id)<span class="badge-indigo">Current</span>@endif</div>
            <p class="mt-2"><span class="text-3xl font-bold tracking-tight text-slate-900">₹{{ number_format($plan->price) }}</span>
                <span class="text-slate-500 text-sm">/month</span></p>
            <ul class="mt-4 space-y-2 text-sm text-slate-600 flex-1">
                @foreach($plan->features ?? [] as $feature)
                    <li class="flex items-start gap-2"><span class="mt-0.5 text-indigo-600">@include('partials.icon', ['name' => 'check', 'class' => 'h-4 w-4'])</span><span>{{ $feature }}</span></li>
                @endforeach
            </ul>
            @if($tenant->plan_id === $plan->id)
                <button disabled class="btn-secondary mt-6 min-h-[44px] w-full opacity-60">Current Plan</button>
            @else
                <form method="POST" action="{{ route('tenant.subscription.upgrade', $tenant) }}" class="mt-6"
                      data-confirm="Switch to {{ $plan->name }} plan? (Demo payment)">
                    @csrf
                    <input type="hidden" name="plan" value="{{ $plan->slug }}">
                    <input name="coupon_code" maxlength="40" placeholder="Coupon code (optional)" class="input mb-2 uppercase">
                    <button class="btn-primary min-h-[44px] w-full">Switch to {{ $plan->name }}</button>
                </form>
            @endif
        </div>
    @endforeach
</div>
<p class="text-xs text-slate-400 mt-4">Demo mode: plan switch is instant, no real payment is taken. Razorpay checkout plugs in here later.</p>
@endsection
