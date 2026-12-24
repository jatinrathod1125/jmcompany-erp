@extends('layouts.tenant')
@section('title', 'Orders')
@section('heading', 'Orders')
@section('content')

<div class="flex flex-wrap gap-2 mb-5">
    @foreach(['all' => 'All', 'dine_in' => '🍽️ Dine-in', 'takeaway' => '🛍️ Takeaway', 'delivery' => '🛵 Delivery'] as $value => $label)
        <a href="{{ route('tenant.orders', [$tenant, 'type' => $value]) }}"
           class="rounded-full px-4 py-2 text-sm font-bold border {{ $type === $value ? 'brand-gradient text-white border-transparent' : 'bg-white border-slate-200' }}">{{ $label }}</a>
    @endforeach
    <a href="{{ route('tenant.pos', $tenant) }}" class="btn-primary ml-auto !py-2">+ New Bill</a>
</div>

<div class="space-y-3">
    @forelse($orders as $order)
        <div class="card p-4 sm:p-5" x-data="{ split: false }">
            <div class="flex flex-wrap items-center gap-3">
                <div class="min-w-0">
                    <p class="font-extrabold">{{ $order->order_no }}
                        <span class="text-xs font-bold rounded-full px-2 py-0.5 bg-indigo-50 text-indigo-600 capitalize">{{ str_replace('_', '-', $order->type) }}</span>
                        <span class="text-xs font-bold rounded-full px-2 py-0.5 capitalize
                            {{ in_array($order->status, ['served','completed']) ? 'bg-emerald-50 text-emerald-600' : ($order->status === 'cancelled' ? 'bg-rose-50 text-rose-600' : 'bg-amber-50 text-amber-600') }}">
                            {{ $order->status }}</span>
                    </p>
                    <p class="text-xs text-slate-400 mt-0.5">
                        {{ $order->created_at->format('d M, h:i A') }}
                        @if($order->table) · {{ $order->table->name }} @endif
                        @if($order->customer_name) · {{ $order->customer_name }} @endif
                        @if($order->customer_phone) · {{ $order->customer_phone }} @endif
                        · {{ strtoupper($order->payment_method ?? 'cash') }}
                    </p>
                </div>
                <p class="ml-auto text-xl font-extrabold text-indigo-600">₹{{ number_format($order->total) }}</p>
            </div>

            <p class="text-sm text-slate-500 mt-2">
                {{ $order->items->map(fn($i) => $i->qty . '× ' . $i->name)->join(', ') }}
            </p>
            @if($order->delivery_address)
                <p class="text-sm text-slate-500 mt-1">📍 {{ $order->delivery_address }}</p>
            @endif
            @if($order->split_payments)
                <p class="text-xs font-semibold text-cyan-700 mt-2">✂️ Split:
                    {{ collect($order->split_payments)->map(fn($s) => ($s['name'] ?? 'Person') . ' ₹' . number_format($s['amount']))->join(' · ') }}</p>
            @endif

            <div class="flex flex-wrap gap-3 mt-3 text-sm font-bold">
                <a href="{{ route('tenant.kot.show', [$tenant, $order]) }}" target="_blank" class="text-indigo-600">🖨️ KOT</a>
                <button @click="split = !split" class="text-cyan-600">✂️ Split bill</button>
            </div>

            {{-- 23: split this bill --}}
            <form x-show="split" method="POST" action="{{ route('tenant.orders.split', [$tenant, $order]) }}"
                  class="mt-3 rounded-2xl bg-indigo-50 p-4" x-data="{ people: 2 }">
                @csrf
                <div class="flex items-center gap-2 text-sm font-bold">
                    Split ₹{{ number_format($order->total) }} between
                    <button type="button" @click="people = Math.max(2, people - 1)" class="h-7 w-7 rounded-lg bg-white border font-extrabold">−</button>
                    <span x-text="people"></span>
                    <button type="button" @click="people++" class="h-7 w-7 rounded-lg bg-white border font-extrabold">+</button>
                    people
                </div>
                <template x-for="i in people" :key="i">
                    <div class="flex gap-2 mt-2">
                        <input :name="`split_payments[${i-1}][name]`" :value="'Person ' + i" class="input !py-2">
                        <input :name="`split_payments[${i-1}][amount]`" type="number" step="0.01"
                               :value="({{ $order->total }} / people).toFixed(2)" class="input !py-2 !w-32">
                        <select :name="`split_payments[${i-1}][method]`" class="input !py-2 !w-auto">
                            <option value="upi">UPI</option><option value="cash">Cash</option><option value="card">Card</option>
                        </select>
                    </div>
                </template>
                <button class="btn-primary mt-3 !py-2">Save Split</button>
            </form>
        </div>
    @empty
        <div class="card p-10 text-center text-slate-500">No orders yet. Open the billing counter and place your first order.</div>
    @endforelse
</div>

<div class="mt-5">{{ $orders->links() }}</div>
@endsection
