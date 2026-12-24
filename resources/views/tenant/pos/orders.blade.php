@extends('layouts.tenant')
@section('title', 'Orders')
@section('heading', 'Orders')
@section('content')

<div class="mb-5 flex flex-wrap items-center gap-2">
    @foreach(['all' => 'All', 'dine_in' => 'Dine-in', 'takeaway' => 'Takeaway', 'delivery' => 'Delivery'] as $value => $label)
        <a href="{{ route('tenant.orders', [$tenant, 'type' => $value]) }}"
           class="rounded-full px-3.5 py-1.5 text-[13px] font-semibold ring-1 ring-inset transition {{ $type === $value ? 'bg-indigo-600 text-white ring-indigo-600' : 'bg-white text-slate-600 ring-slate-300 hover:bg-slate-50 hover:text-slate-900' }}">{{ $label }}</a>
    @endforeach
    <a href="{{ route('tenant.pos', $tenant) }}" class="btn-primary ml-auto !py-2">
        @include('partials.icon', ['name' => 'plus', 'class' => 'h-4 w-4']) New bill
    </a>
</div>

<div class="space-y-3">
    @forelse($orders as $order)
        <div class="card p-4 sm:p-5" x-data="{ split: false }">
            <div class="flex flex-wrap items-start gap-3">
                <div class="min-w-0">
                    <p class="flex flex-wrap items-center gap-2">
                        <span class="font-bold text-slate-900">{{ $order->order_no }}</span>
                        <span class="badge-indigo capitalize">{{ str_replace('_', '-', $order->type) }}</span>
                        <span class="capitalize {{ in_array($order->status, ['served','completed']) ? 'badge-green' : ($order->status === 'cancelled' ? 'badge-red' : 'badge-amber') }}">
                            {{ $order->status }}</span>
                    </p>
                    <p class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-0.5 text-xs text-slate-500">
                        <span class="inline-flex items-center gap-1">
                            @include('partials.icon', ['name' => 'clock', 'class' => 'h-3.5 w-3.5']) {{ $order->created_at->format('d M, h:i A') }}
                        </span>
                        @if($order->table)<span>· {{ $order->table->name }}</span>@endif
                        @if($order->customer_name)<span>· {{ $order->customer_name }}</span>@endif
                        @if($order->customer_phone)<span>· {{ $order->customer_phone }}</span>@endif
                        <span>· {{ strtoupper($order->payment_method ?? 'cash') }}</span>
                    </p>
                </div>
                <p class="ml-auto text-lg font-bold tracking-tight text-slate-900">₹{{ number_format($order->total) }}</p>
            </div>

            <p class="mt-2.5 text-sm leading-relaxed text-slate-600">
                {{ $order->items->map(fn($i) => $i->qty . '× ' . $i->name)->join(', ') }}
            </p>
            @if($order->delivery_address)
                <p class="mt-1.5 flex items-start gap-1.5 text-sm text-slate-500">
                    <span class="mt-0.5 shrink-0 text-slate-400">@include('partials.icon', ['name' => 'pin', 'class' => 'h-4 w-4'])</span>
                    {{ $order->delivery_address }}
                </p>
            @endif
            @if($order->split_payments)
                <p class="mt-2 flex items-start gap-1.5 text-xs font-medium text-slate-600">
                    <span class="shrink-0 text-indigo-600">@include('partials.icon', ['name' => 'users', 'class' => 'h-4 w-4'])</span>
                    <span>Split: {{ collect($order->split_payments)->map(fn($s) => ($s['name'] ?? 'Person') . ' ₹' . number_format($s['amount']))->join(' · ') }}</span>
                </p>
            @endif

            <div class="mt-3.5 flex flex-wrap gap-2 border-t border-slate-100 pt-3.5">
                <a href="{{ route('tenant.kot.show', [$tenant, $order]) }}" target="_blank" class="btn-secondary !px-3 !py-1.5 !text-[13px]">
                    @include('partials.icon', ['name' => 'document', 'class' => 'h-4 w-4']) Print KOT
                </a>
                <button @click="split = !split" class="btn-secondary !px-3 !py-1.5 !text-[13px]">
                    @include('partials.icon', ['name' => 'users', 'class' => 'h-4 w-4']) Split bill
                </button>
            </div>

            {{-- split this bill --}}
            <form x-show="split" x-cloak method="POST" action="{{ route('tenant.orders.split', [$tenant, $order]) }}"
                  class="mt-3 rounded-xl bg-slate-50 p-4 ring-1 ring-inset ring-slate-200" x-data="{ people: 2 }">
                @csrf
                <div class="flex flex-wrap items-center gap-2 text-sm font-semibold text-slate-800">
                    Split ₹{{ number_format($order->total) }} between
                    <span class="inline-flex items-center rounded-lg bg-white ring-1 ring-inset ring-slate-300">
                        <button type="button" @click="people = Math.max(2, people - 1)" class="grid h-7 w-7 place-items-center rounded-l-lg hover:bg-slate-50" aria-label="Fewer people">−</button>
                        <span class="w-7 text-center" x-text="people"></span>
                        <button type="button" @click="people++" class="grid h-7 w-7 place-items-center rounded-r-lg hover:bg-slate-50" aria-label="More people">+</button>
                    </span>
                    people
                </div>
                <template x-for="i in people" :key="i">
                    <div class="mt-2 flex gap-2">
                        <input :name="`split_payments[${i-1}][name]`" :value="'Person ' + i" class="input">
                        <input :name="`split_payments[${i-1}][amount]`" type="number" step="0.01"
                               :value="({{ $order->total }} / people).toFixed(2)" class="input !w-32">
                        <select :name="`split_payments[${i-1}][method]`" class="input !w-auto">
                            <option value="upi">UPI</option><option value="cash">Cash</option><option value="card">Card</option>
                        </select>
                    </div>
                </template>
                <button class="btn-primary mt-3 !py-2">Save split</button>
            </form>
        </div>
    @empty
        <div class="card p-10 text-center">
            <span class="mx-auto grid h-11 w-11 place-items-center rounded-full bg-slate-100 text-slate-400">
                @include('partials.icon', ['name' => 'receipt', 'class' => 'h-5 w-5'])
            </span>
            <p class="mt-3 text-sm font-semibold text-slate-900">No orders yet</p>
            <p class="mx-auto mt-1 max-w-sm text-sm text-slate-500">Open the billing counter and place your first order.</p>
            <a href="{{ route('tenant.pos', $tenant) }}" class="btn-primary mt-4 !py-2">
                @include('partials.icon', ['name' => 'cart', 'class' => 'h-4 w-4']) Open billing counter
            </a>
        </div>
    @endforelse
</div>

<div class="mt-5">{{ $orders->links() }}</div>
@endsection
