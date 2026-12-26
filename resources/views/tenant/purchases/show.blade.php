@extends('layouts.tenant')
@section('title', 'Purchase Order')
@section('heading', 'Goods Received')
@section('content')

<div class="card p-5 sm:p-6">
 <div class="flex flex-wrap gap-3 items-start">
  <div><h2 class="page-title">{{ $po->po_no }}</h2>
  <p class="text-slate-500 text-sm">{{ $po->supplier?->name }} · {{ $po->supplier?->phone }} · ordered {{ $po->created_at->format('d M Y') }}
  @if($po->expected_date) · expected {{ $po->expected_date->format('d M Y') }}@endif</p></div>
  <span class="ml-auto uppercase {{ $po->status==='received' ? 'badge-green' : 'badge-amber' }}">{{ str_replace('_', ' ', $po->status) }}</span>
 </div>
 <form method="POST" action="{{ route('tenant.purchases.receive', [$tenant,$po]) }}">@csrf
 <div class="mt-5 overflow-x-auto rounded-xl border border-slate-200"><table class="w-full text-sm min-w-[620px]">
  <thead><tr><th class="th">Item</th><th class="th">Ordered</th><th class="th">Cost</th><th class="th">Amount</th><th class="th">Received so far</th><th class="th">Receive now</th></tr></thead>
  <tbody>@foreach($po->items as $item)<tr class="hover:bg-slate-50">
   <td class="td font-semibold text-slate-900">{{ $item->name }}</td><td class="td">{{ $item->qty }}</td>
   <td class="td">₹{{ number_format($item->cost_price,2) }}</td>
   <td class="td font-semibold text-slate-900">₹{{ number_format($item->qty*$item->cost_price) }}</td>
   <td class="td">{{ $item->received_qty }} / {{ $item->qty }}</td>
   <td class="td">@if($po->status==='received' || $po->status==='cancelled')<span class="badge-green">@include('partials.icon', ['name' => 'check', 'class' => 'h-3.5 w-3.5']) {{ $item->received_qty }}</span>
    @else<input name="received[{{ $item->id }}]" type="number" min="0" max="{{ max(0, $item->qty - $item->received_qty) }}" value="{{ max(0, $item->qty - $item->received_qty) }}" class="input !w-24 !py-1.5">@endif</td>
  </tr>@endforeach</tbody></table></div>
 <div class="flex flex-wrap gap-3 items-center mt-6">
  <p class="text-slate-500">PO Total <span class="text-lg font-bold text-slate-900">₹{{ number_format($po->total) }}</span></p>
  @if($po->status!=='received' && $po->status!=='cancelled')
   <button class="btn-primary ml-auto min-h-[44px] w-full sm:w-auto">@include('partials.icon', ['name' => 'check', 'class' => 'h-4 w-4']) Receive Goods &amp; Update Stock</button>
  @elseif($po->received_at)<p class="ml-auto text-sm text-emerald-700 font-semibold">Received {{ $po->received_at->format('d M Y, h:i A') }}</p>@endif
 </div></form>
 @if(in_array($po->status, ['ordered', 'partially_received'], true))
 <form method="POST" action="{{ route('tenant.purchases.cancel', [$tenant,$po]) }}" data-confirm="Cancel this PO?" class="mt-3">@csrf
  <button class="min-h-[44px] text-sm font-semibold text-rose-600 hover:text-rose-700">Cancel PO</button></form>@endif
</div>
@endsection
