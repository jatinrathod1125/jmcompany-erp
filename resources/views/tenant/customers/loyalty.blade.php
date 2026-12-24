@extends('layouts.tenant')
@section('title', 'Loyalty Points')
@section('heading', '⭐ Loyalty Points')
@section('content')

<div class="grid lg:grid-cols-3 gap-5 items-start">
    <div class="space-y-5">
        <form method="POST" action="{{ route('tenant.loyalty.settings', $tenant) }}" class="card p-5">
            @csrf @method('PUT')
            <h3 class="font-extrabold text-lg">Earn / redeem rules</h3>
            <label class="label mt-4">Points per ₹100 spent</label>
            <input name="earn_per_100" type="number" step="0.5" min="0" value="{{ $settings['earn_per_100'] }}" class="input">
            <label class="label mt-3">1 point = ₹</label>
            <input name="point_value" type="number" step="0.5" min="0" value="{{ $settings['point_value'] }}" class="input">
            <button class="btn-primary w-full mt-4">Save Rules</button>
            <p class="text-sm text-slate-500 mt-3">Example: ₹500 bill = {{ 5 * $settings['earn_per_100'] }} points = ₹{{ number_format(5 * $settings['earn_per_100'] * $settings['point_value']) }} value.</p>
        </form>

        <form method="POST" action="{{ route('tenant.loyalty.adjust', $tenant) }}" class="card p-5">
            @csrf
            <h3 class="font-extrabold text-lg">Add / redeem points</h3>
            <label class="label mt-4">Customer</label>
            <select name="customer_id" required class="input">
                <option value="">Select customer</option>
                @foreach($customers as $c)<option value="{{ $c->id }}">{{ $c->name }} · ⭐ {{ $c->loyalty_points }}</option>@endforeach
            </select>
            <label class="label mt-3">Points (+ add, − redeem)</label>
            <input name="points" type="number" required class="input" placeholder="e.g. 50 or -100">
            <label class="label mt-3">Reason</label>
            <input name="reason" class="input" placeholder="e.g. Birthday bonus / redeemed on bill">
            <button class="btn-primary w-full mt-4">Update Points</button>
        </form>
    </div>

    <div class="lg:col-span-2 space-y-5">
        <div class="card p-5">
            <h3 class="font-extrabold text-lg">🏆 Top customers</h3>
            <div class="grid sm:grid-cols-2 gap-3 mt-4">
                @foreach($top as $c)
                    <a href="{{ route('tenant.customers.show', [$tenant, $c]) }}" class="flex items-center gap-3 rounded-2xl bg-slate-50 hover:bg-indigo-50 border border-slate-100 p-4 transition">
                        <span class="h-11 w-11 rounded-xl brand-gradient text-white grid place-items-center font-extrabold">{{ strtoupper(substr($c->name, 0, 1)) }}</span>
                        <span class="min-w-0"><span class="font-bold block truncate">{{ $c->name }}</span>
                        <span class="text-xs text-slate-400">{{ $c->group_name }}</span></span>
                        <span class="ml-auto font-extrabold text-amber-600">⭐ {{ $c->loyalty_points }}</span>
                    </a>
                @endforeach
            </div>
        </div>
        <div class="card p-5">
            <h3 class="font-extrabold text-lg">Recent point activity</h3>
            <ul class="mt-3 divide-y divide-slate-50 text-sm">
                @forelse($recent as $t)
                    <li class="py-2.5 flex justify-between gap-3">
                        <span><span class="font-bold">{{ $t->customer?->name }}</span> · {{ $t->reason }}
                        <span class="text-slate-400 text-xs">{{ $t->created_at->diffForHumans() }}</span></span>
                        <span class="font-extrabold {{ $t->points > 0 ? 'text-emerald-600' : 'text-rose-600' }}">{{ $t->points > 0 ? '+' : '' }}{{ $t->points }} ⭐</span></li>
                @empty <li class="py-4 text-slate-500">No point activity yet.</li> @endforelse
            </ul>
        </div>
    </div>
</div>
@endsection
