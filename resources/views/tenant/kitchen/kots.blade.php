@extends('layouts.tenant')
@section('title', 'KOT Tickets')
@section('heading', 'KOT Tickets')
@section('content')

<div class="card overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm min-w-[680px]">
            <thead>
                <tr><th class="th">KOT</th><th class="th">Order</th><th class="th">Items</th>
                    <th class="th">Type</th><th class="th">Status</th><th class="th">Time</th><th class="th"></th></tr>
            </thead>
            <tbody>
            @forelse($orders as $order)
                <tr class="hover:bg-slate-50">
                    <td class="td font-bold text-slate-900">{{ $order->kot_no }}</td>
                    <td class="td font-semibold text-slate-900">{{ $order->order_no }}</td>
                    <td class="td text-slate-500">{{ $order->items->sum('qty') }} items</td>
                    <td class="td capitalize">{{ str_replace('_', '-', $order->type) }}</td>
                    <td class="td"><span class="badge-indigo capitalize">{{ $order->status }}</span></td>
                    <td class="td text-slate-500">{{ $order->created_at->format('h:i A') }}</td>
                    <td class="td text-right"><a target="_blank" href="{{ route('tenant.kot.show', [$tenant, $order]) }}" class="inline-flex items-center gap-1 min-h-[44px] text-indigo-600 font-semibold hover:text-indigo-700">@include('partials.icon', ['name' => 'receipt', 'class' => 'h-4 w-4']) Print</a></td>
                </tr>
            @empty
                <tr><td colspan="7" class="td py-10 text-center text-slate-500">No KOTs yet. Place an order from POS.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-5">{{ $orders->links() }}</div>
@endsection
