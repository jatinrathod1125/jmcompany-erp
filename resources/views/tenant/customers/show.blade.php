@extends('layouts.tenant')
@section('title', $customer->name)
@section('heading', '👤 ' . $customer->name)
@section('content')

<div class="rounded-3xl text-white p-6 sm:p-8 shadow-xl shadow-indigo-200" style="background:linear-gradient(120deg,#312e81,#1d4ed8 60%,#0e7490)">
    <div class="flex flex-wrap items-center gap-5">
        <span class="h-20 w-20 rounded-3xl bg-white/15 grid place-items-center text-4xl font-extrabold">{{ strtoupper(substr($customer->name, 0, 1)) }}</span>
        <div class="min-w-0">
            <h2 class="text-2xl sm:text-3xl font-extrabold">{{ $customer->name }}</h2>
            <p class="text-cyan-100 text-sm mt-1">{{ $customer->phone ?? '—' }} · {{ $customer->group_name }}
                @if($customer->birthday) · 🎂 {{ $customer->birthday->format('d M') }} @endif
                @if($customer->tags) · {{ $customer->tags }} @endif</p>
            @if($customer->phone)
                <a target="_blank" href="https://wa.me/91{{ preg_replace('/\D/', '', $customer->phone) }}" class="inline-block mt-3 bg-emerald-500 hover:bg-emerald-400 font-bold rounded-xl px-4 py-2 text-sm">💬 WhatsApp</a>
            @endif
        </div>
        <div class="ml-auto grid grid-cols-2 sm:grid-cols-4 gap-3 text-center">
            @foreach([['Orders', $customer->total_orders], ['Spent', '₹'.number_format($customer->total_spent)], ['Points', '⭐ '.$customer->loyalty_points], ['Due', '₹'.number_format($due)]] as [$k, $v])
                <div class="glass rounded-2xl px-4 py-3"><p class="text-xs text-cyan-200 font-bold uppercase">{{ $k }}</p><p class="font-extrabold text-lg">{{ $v }}</p></div>
            @endforeach
        </div>
    </div>
</div>

<div class="grid lg:grid-cols-2 gap-5 mt-5 items-start">
    <div class="card p-5">
        <h3 class="font-extrabold text-lg">Recent orders</h3>
        <ul class="mt-3 divide-y divide-slate-50">
            @forelse($orders as $o)
                <li class="py-3 flex justify-between gap-3 text-sm">
                    <span><span class="font-bold">{{ $o->order_no }}</span>
                    <span class="block text-xs text-slate-400">{{ $o->created_at->format('d M Y') }} · {{ ucfirst($o->type) }} · {{ $o->status }}</span></span>
                    <span class="font-extrabold">₹{{ number_format($o->total) }}</span></li>
            @empty <li class="py-6 text-slate-500 text-sm">No orders yet.</li> @endforelse
        </ul>
        <h3 class="font-extrabold text-lg mt-6">Invoices</h3>
        <ul class="mt-3 divide-y divide-slate-50">
            @forelse($invoices as $inv)
                <li class="py-3 flex justify-between gap-3 text-sm">
                    <a class="font-bold text-indigo-600 hover:underline" href="{{ route('tenant.invoices.print', [$tenant, $inv]) }}">{{ $inv->invoice_no }}</a>
                    <span>@include('tenant.invoices._status', ['status' => $inv->status]) <span class="font-extrabold ml-2">₹{{ number_format($inv->total) }}</span></span></li>
            @empty <li class="py-6 text-slate-500 text-sm">No invoices yet.</li> @endforelse
        </ul>
    </div>

    <div class="space-y-5">
        <div class="card p-5">
            <h3 class="font-extrabold text-lg">Payments</h3>
            <ul class="mt-3 divide-y divide-slate-50 text-sm">
                @forelse($payments as $p)
                    <li class="py-2.5 flex justify-between"><span>{{ $p->created_at->format('d M') }} · <span class="uppercase font-bold text-xs">{{ $p->method }}</span></span>
                    <span class="font-extrabold text-emerald-600">₹{{ number_format($p->amount) }}</span></li>
                @empty <li class="py-4 text-slate-500">No payments recorded.</li> @endforelse
            </ul>
            <h3 class="font-extrabold text-lg mt-6">Loyalty history</h3>
            <ul class="mt-3 divide-y divide-slate-50 text-sm">
                @forelse($points as $t)
                    <li class="py-2.5 flex justify-between"><span>{{ $t->reason }} <span class="text-slate-400 text-xs">{{ $t->created_at->format('d M') }}</span></span>
                    <span class="font-extrabold {{ $t->points > 0 ? 'text-emerald-600' : 'text-rose-600' }}">{{ $t->points > 0 ? '+' : '' }}{{ $t->points }} ⭐</span></li>
                @empty <li class="py-4 text-slate-500">No points yet.</li> @endforelse
            </ul>
        </div>

        <form method="POST" action="{{ route('tenant.customers.update', [$tenant, $customer]) }}" class="card p-5">
            @csrf @method('PUT')
            <h3 class="font-extrabold">Edit customer</h3>
            <div class="grid sm:grid-cols-2 gap-3 mt-3">
                <div><label class="label">Name</label><input name="name" value="{{ $customer->name }}" required class="input"></div>
                <div><label class="label">Phone</label><input name="phone" value="{{ $customer->phone }}" class="input"></div>
                <div><label class="label">Group</label>
                    <select name="group_name" class="input">@foreach(['Regular','VIP','Wholesale','Student'] as $g)<option @selected($customer->group_name === $g)>{{ $g }}</option>@endforeach</select></div>
                <div><label class="label">Birthday</label><input name="birthday" type="date" value="{{ $customer->birthday?->format('Y-m-d') }}" class="input"></div>
                <div><label class="label">Tags</label><input name="tags" value="{{ $customer->tags }}" class="input"></div>
                <div><label class="label">Email</label><input name="email" type="email" value="{{ $customer->email }}" class="input"></div>
            </div>
            <label class="label mt-3">Address</label><input name="address" value="{{ $customer->address }}" class="input">
            <div class="flex gap-2 mt-4">
                <button class="btn-primary flex-1">Save</button>
            </div>
        </form>
        <form method="POST" action="{{ route('tenant.customers.destroy', [$tenant, $customer]) }}"
              onsubmit="return confirm('Delete {{ $customer->name }}?')">
            @csrf @method('DELETE')
            <button class="text-rose-600 font-bold text-sm hover:underline">Delete customer</button>
        </form>
    </div>
</div>
@endsection
