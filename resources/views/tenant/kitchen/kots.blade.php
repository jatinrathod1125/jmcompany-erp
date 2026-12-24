@extends('layouts.tenant')
@section('title', 'KOT Tickets')
@section('heading', 'KOT Tickets')
@section('content')

<div class="card overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm min-w-[680px]">
            <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-400">
                <tr><th class="px-5 py-3">KOT</th><th class="px-5 py-3">Order</th><th class="px-5 py-3">Items</th>
                    <th class="px-5 py-3">Type</th><th class="px-5 py-3">Status</th><th class="px-5 py-3">Time</th><th class="px-5 py-3"></th></tr>
            </thead>
            <tbody>
            @forelse($orders as $order)
                <tr class="border-t border-slate-100">
                    <td class="px-5 py-3 font-extrabold">{{ $order->kot_no }}</td>
                    <td class="px-5 py-3 font-semibold">{{ $order->order_no }}</td>
                    <td class="px-5 py-3 text-slate-500">{{ $order->items->sum('qty') }} items</td>
                    <td class="px-5 py-3 capitalize">{{ str_replace('_', '-', $order->type) }}</td>
                    <td class="px-5 py-3"><span class="text-xs font-bold rounded-full bg-indigo-50 text-indigo-600 px-2.5 py-1 capitalize">{{ $order->status }}</span></td>
                    <td class="px-5 py-3 text-slate-500">{{ $order->created_at->format('h:i A') }}</td>
                    <td class="px-5 py-3 text-right"><a target="_blank" href="{{ route('tenant.kot.show', [$tenant, $order]) }}" class="text-indigo-600 font-bold">Print 🖨️</a></td>
                </tr>
            @empty
                <tr><td colspan="7" class="px-5 py-10 text-center text-slate-500">No KOTs yet. Place an order from POS.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-5">{{ $orders->links() }}</div>
@endsection
