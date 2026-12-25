@extends('layouts.tenant')
@section('title', 'Purchase Orders')
@section('heading', 'Purchase Orders')
@section('content')

<div class="card overflow-hidden">
 <div class="flex flex-wrap gap-3 items-center p-5 pb-3"><h3 class="section-title">Purchase orders</h3>
 <a href="{{ route('tenant.purchases.create', $tenant) }}" class="btn-primary ml-auto min-h-[44px]">@include('partials.icon', ['name' => 'plus', 'class' => 'h-4 w-4']) New PO</a></div>
 <div class="overflow-x-auto"><table class="w-full text-sm min-w-[680px]">
  <thead><tr><th class="th">PO No</th><th class="th">Supplier</th><th class="th">Items</th><th class="th">Total</th><th class="th">Status</th><th class="th text-right">Open</th></tr></thead>
  <tbody>@forelse($orders as $po)<tr class="hover:bg-slate-50">
   <td class="td font-bold text-slate-900">{{ $po->po_no }}<span class="block text-xs font-normal text-slate-400">{{ $po->created_at->format('d M Y') }}</span></td>
   <td class="td">{{ $po->supplier?->name }}</td><td class="td">{{ $po->items->count() }}</td>
   <td class="td font-semibold text-slate-900">₹{{ number_format($po->total) }}</td>
   <td class="td"><span class="uppercase {{ $po->status==='received' ? 'badge-green' : ($po->status==='cancelled' ? 'badge-red' : 'badge-amber') }}">{{ $po->status }}</span></td>
   <td class="td text-right"><a class="inline-flex items-center gap-1 min-h-[44px] font-semibold text-indigo-600 hover:text-indigo-700" href="{{ route('tenant.purchases.show', [$tenant,$po]) }}">View @include('partials.icon', ['name' => 'arrow', 'class' => 'h-4 w-4'])</a></td>
  </tr>@empty<tr><td colspan="6" class="td py-8 text-center text-slate-500">No purchase orders yet.</td></tr>@endforelse</tbody></table></div>
</div>
@endsection
