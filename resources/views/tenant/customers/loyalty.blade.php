@extends('layouts.tenant')
@section('title', 'Loyalty Points')
@section('heading', 'Loyalty Points')
@section('content')

<div class="grid lg:grid-cols-3 gap-5 items-start">
    <div class="space-y-5">
        <form method="POST" action="{{ route('tenant.loyalty.settings', $tenant) }}" class="card p-5">
            @csrf @method('PUT')
            <h3 class="section-title">Earn / redeem rules</h3>
            <label class="label mt-4">Points per ₹100 spent</label>
            <input name="earn_per_100" type="number" step="0.5" min="0" value="{{ $settings['earn_per_100'] }}" class="input">
            <label class="label mt-3">1 point = ₹</label>
            <input name="point_value" type="number" step="0.5" min="0" value="{{ $settings['point_value'] }}" class="input">
            <button class="btn-primary mt-4 min-h-[44px] w-full">Save Rules</button>
            <p class="text-sm text-slate-500 mt-3">Example: ₹500 bill = {{ 5 * $settings['earn_per_100'] }} points = ₹{{ number_format(5 * $settings['earn_per_100'] * $settings['point_value']) }} value.</p>
        </form>

        <form method="POST" action="{{ route('tenant.loyalty.adjust', $tenant) }}" class="card p-5">
            @csrf
            <h3 class="section-title">Add / redeem points</h3>
            <label class="label mt-4">Customer</label>
            <select name="customer_id" required class="input">
                <option value="">Select customer</option>
                @foreach($customers as $c)<option value="{{ $c->id }}">{{ $c->name }} · {{ $c->loyalty_points }} pts</option>@endforeach
            </select>
            <label class="label mt-3">Points (+ add, − redeem)</label>
            <input name="points" type="number" required class="input" placeholder="e.g. 50 or -100">
            <label class="label mt-3">Reason</label>
            <input name="reason" class="input" placeholder="e.g. Birthday bonus / redeemed on bill">
            <button class="btn-primary mt-4 min-h-[44px] w-full">Update Points</button>
        </form>
    </div>

    <div class="lg:col-span-2 space-y-5">
        <div class="card p-5">
            <h3 class="section-title flex items-center gap-2"><span class="text-indigo-600">@include('partials.icon', ['name' => 'star', 'class' => 'h-5 w-5'])</span> Top customers</h3>
            <div class="grid sm:grid-cols-2 gap-3 mt-4">
                @forelse($top as $c)
                    <a href="{{ route('tenant.customers.show', [$tenant, $c]) }}" class="flex min-h-[44px] items-center gap-3 rounded-xl border border-slate-200 bg-white p-4 transition hover:border-indigo-300 hover:bg-slate-50">
                        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-indigo-50 text-sm font-bold text-indigo-700 ring-1 ring-inset ring-indigo-600/15">{{ strtoupper(substr($c->name, 0, 1)) }}</span>
                        <span class="min-w-0"><span class="block truncate font-semibold text-slate-900">{{ $c->name }}</span>
                        <span class="text-xs text-slate-400">{{ $c->group_name }}</span></span>
                        <span class="badge-amber ml-auto shrink-0">{{ $c->loyalty_points }} pts</span>
                    </a>
                @empty
                    <p class="text-sm text-slate-500">No customers yet. Points will rank here once customers earn them.</p>
                @endforelse
            </div>
        </div>
        <div class="card p-5">
            <h3 class="section-title">Recent point activity</h3>
            <ul class="mt-3 divide-y divide-slate-100 text-sm">
                @forelse($recent as $t)
                    <li class="py-2.5 flex justify-between gap-3">
                        <span><span class="font-semibold text-slate-900">{{ $t->customer?->name }}</span> · {{ $t->reason }}
                        <span class="text-slate-400 text-xs">{{ $t->created_at->diffForHumans() }}</span></span>
                        <span class="font-bold {{ $t->points > 0 ? 'text-emerald-600' : 'text-rose-600' }}">{{ $t->points > 0 ? '+' : '' }}{{ $t->points }} pts</span></li>
                @empty <li class="py-4 text-slate-500">No point activity yet.</li> @endforelse
            </ul>
        </div>
    </div>
</div>
@endsection
