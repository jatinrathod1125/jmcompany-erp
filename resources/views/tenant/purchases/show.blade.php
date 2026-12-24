@extends('layouts.tenant')
@section('title', 'Purchase Order')
@section('heading', '📥 Goods Received (45)')
@section('content')

<div class="card p-5 sm:p-6">
 <div class="flex flex-wrap gap-3 items-start">
  <div><h2 class="text-2xl font-extrabold">{{ $po->po_no }}</h2>
  <p class="text-slate-500 text-sm">{{ $po->supplier?->name }} · {{ $po->supplier?->phone }} · ordered {{ $po->created_at->format('d M Y') }}
  @if($po->expected_date) · expected {{ $po->expected_date->format('d M Y') }}@endif</p></div>
  <span class="ml-auto text-xs font-bold uppercase rounded-full px-3 py-1.5 {{ $po->status==='received' ? 'bg-emerald-50 text-emerald-600' : 'bg-amber-50 text-amber-600' }}">{{ $po->status }}</span>
 </div>
 <form method="POST" action="{{ route('tenant.purchases.receive', [$tenant,$po]) }}">@csrf
 <div class="mt-5 overflow-x-auto"><table class="w-full text-sm min-w-[620px]">
  <thead><tr class="text-left text-xs uppercase text-slate-400 border-b"><th class="py-3 pr-4">Item</th><th class="py-3 pr-4">Ordered</th><th class="py-3 pr-4">Cost</th><th class="py-3 pr-4">Amount</th><th class="py-3">Received qty</th></tr></thead>
  <tbody>@foreach($po->items as $item)<tr class="border-b border-slate-50">
   <td class="py-3.5 pr-4 font-semibold">{{ $item->name }}</td><td class="py-3.5 pr-4">{{ $item->qty }}</td>
   <td class="py-3.5 pr-4">₹{{ number_format($item->cost_price,2) }}</td>
   <td class="py-3.5 pr-4 font-bold">₹{{ number_format($item->qty*$item->cost_price) }}</td>
   <td class="py-3.5">@if($po->status==='received')<span class="font-bold text-emerald-600">{{ $item->received_qty }} ✅</span>
    @else<input name="received[{{ $item->id }}]" type="number" min="0" max="{{ $item->qty }}" value="{{ $item->qty }}" class="input !w-24 !py-1.5">@endif</td>
  </tr>@endforeach</tbody></table></div>
 <div class="flex flex-wrap gap-3 items-center mt-6">
  <p class="text-lg">PO Total <span class="font-extrabold text-indigo-600">₹{{ number_format($po->total) }}</span></p>
  @if($po->status!=='received' && $po->status!=='cancelled')
   <button class="btn-primary ml-auto">📥 Receive Goods & Update Stock</button>
  @elseif($po->received_at)<p class="ml-auto text-sm text-emerald-600 font-bold">Received {{ $po->received_at->format('d M Y, h:i A') }}</p>@endif
 </div></form>
 @if($po->status==='ordered')
 <form method="POST" action="{{ route('tenant.purchases.cancel', [$tenant,$po]) }}" data-confirm="Cancel this PO?" class="mt-3">@csrf
  <button class="text-sm font-semibold text-red-600">Cancel PO</button></form>@endif
</div>
@endsection
