@extends('layouts.tenant')
@section('title', 'Purchase Orders')
@section('heading', '🧾 Purchase Orders (44)')
@section('content')

<div class="card p-5 sm:p-6">
 <div class="flex flex-wrap gap-3 items-center"><h3 class="font-extrabold text-lg">Purchase orders</h3>
 <a href="{{ route('tenant.purchases.create', $tenant) }}" class="btn-primary ml-auto">+ New PO</a></div>
 <div class="mt-4 overflow-x-auto"><table class="w-full text-sm min-w-[680px]">
  <thead><tr class="text-left text-xs uppercase text-slate-400 border-b"><th class="py-3 pr-4">PO No</th><th class="py-3 pr-4">Supplier</th><th class="py-3 pr-4">Items</th><th class="py-3 pr-4">Total</th><th class="py-3 pr-4">Status</th><th class="py-3 text-right">Open</th></tr></thead>
  <tbody>@forelse($orders as $po)<tr class="border-b border-slate-50 hover:bg-slate-50">
   <td class="py-3.5 pr-4 font-extrabold">{{ $po->po_no }}<span class="block text-xs font-normal text-slate-400">{{ $po->created_at->format('d M Y') }}</span></td>
   <td class="py-3.5 pr-4">{{ $po->supplier?->name }}</td><td class="py-3.5 pr-4">{{ $po->items->count() }}</td>
   <td class="py-3.5 pr-4 font-bold">₹{{ number_format($po->total) }}</td>
   <td class="py-3.5 pr-4"><span class="text-xs font-bold uppercase rounded-full px-2.5 py-1 {{ $po->status==='received' ? 'bg-emerald-50 text-emerald-600' : ($po->status==='cancelled' ? 'bg-red-50 text-red-600' : 'bg-amber-50 text-amber-600') }}">{{ $po->status }}</span></td>
   <td class="py-3.5 text-right"><a class="font-semibold text-indigo-600" href="{{ route('tenant.purchases.show', [$tenant,$po]) }}">View →</a></td>
  </tr>@empty<tr><td colspan="6" class="py-8 text-center text-slate-500">No purchase orders yet.</td></tr>@endforelse</tbody></table></div>
</div>
@endsection
