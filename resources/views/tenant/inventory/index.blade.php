@extends('layouts.tenant')
@section('title', 'Stock')
@section('heading', 'Stock')
@section('content')

<div class="grid grid-cols-2 xl:grid-cols-4 gap-4">
 <div class="card p-5"><p class="kpi-label">Products</p><p class="kpi-value tabular-nums">{{ $products->count() }}</p><p class="text-xs text-slate-500 mt-1">tracked items</p></div>
 <div class="card p-5"><p class="kpi-label">Stock Value</p><p class="kpi-value tabular-nums">₹{{ number_format($stockValue) }}</p><p class="text-xs text-slate-500 mt-1">at cost price</p></div>
 <div class="card p-5"><p class="kpi-label">Low Stock</p><p class="kpi-value tabular-nums">{{ $lowCount }}</p><p class="text-xs text-slate-500 mt-1">need reorder</p></div>
 <div class="card p-5"><p class="kpi-label">Total Units</p><p class="kpi-value tabular-nums">{{ number_format($products->sum('stock_qty')) }}</p><p class="text-xs text-slate-500 mt-1">in godown</p></div>
</div>
<div class="card p-5 sm:p-6 mt-5">
 <div class="flex flex-wrap gap-3 items-center">
  <h3 class="section-title">Stock list</h3>
  <form class="ml-auto flex gap-2"><input name="search" value="{{ request('search') }}" placeholder="Search product..." class="input !w-52 min-h-[44px]">
  <button class="btn-ghost min-h-[44px]">Search</button></form>
  <a href="{{ route('tenant.low-stock', $tenant) }}" class="btn-secondary min-h-[44px]">@include('partials.icon', ['name' => 'bell', 'class' => 'h-4 w-4']) Low Stock</a>
  <a href="{{ route('tenant.barcode', $tenant) }}" class="btn-primary min-h-[44px]">@include('partials.icon', ['name' => 'tag', 'class' => 'h-4 w-4']) Barcode Labels</a>
 </div>
 <div class="mt-4 overflow-x-auto"><table class="w-full text-sm min-w-[760px]">
  <thead><tr>
   <th class="th">Product</th><th class="th">Category</th><th class="th">Stock</th>
   <th class="th">Alert at</th><th class="th">Value</th><th class="th">Adjust (+ / −)</th></tr></thead>
  <tbody>@foreach($products as $p)
   <tr class="transition hover:bg-slate-50">
    <td class="td font-semibold">{{ $p->name }}<span class="block text-xs text-slate-500 font-normal">{{ $p->barcode ?? 'no barcode yet' }}</span></td>
    <td class="td text-slate-500">{{ $p->category?->name ?? '—' }}</td>
    <td class="td"><span class="font-semibold tabular-nums {{ ($p->stock_qty ?? 0) <= $p->low_stock_alert ? 'text-rose-600' : 'text-emerald-600' }}">{{ $p->stock_qty ?? '—' }} {{ $p->unit }}</span></td>
    <td class="td"><form method="POST" action="{{ route('tenant.stock.alert', [$tenant,$p]) }}" class="flex gap-1">@csrf
     <input name="low_stock_alert" type="number" min="0" value="{{ $p->low_stock_alert }}" class="input !w-20 !py-1.5 min-h-[44px]"><button class="btn-ghost !px-3 !py-1.5 text-xs min-h-[44px]">Set</button></form></td>
    <td class="td">₹{{ number_format(($p->stock_qty ?? 0) * $p->cost_price) }}</td>
    <td class="td"><form method="POST" action="{{ route('tenant.stock.adjust', [$tenant,$p]) }}" class="flex gap-1">@csrf
     <input name="qty" type="number" required placeholder="+10 / -2" class="input !w-24 !py-1.5 min-h-[44px]">
     <input name="reason" placeholder="Reason" class="input !w-32 !py-1.5 hidden sm:block min-h-[44px]">
     <button class="btn-primary !px-3 !py-1.5 text-xs min-h-[44px]">Save</button></form></td>
   </tr>@endforeach</tbody></table></div>
</div>
<div class="card p-5 sm:p-6 mt-5"><h3 class="section-title">Recent stock movements</h3>
 <ul class="mt-3 divide-y divide-slate-100">@forelse($movements as $m)
  <li class="py-2.5 flex flex-wrap gap-2 text-sm"><span class="font-semibold tabular-nums {{ $m->qty >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">{{ $m->qty >= 0 ? '+' : '' }}{{ $m->qty }}</span>
  <span class="font-semibold">{{ $m->product?->name }}</span><span class="text-slate-500">{{ ucfirst($m->type) · {{ $m->reason }} · balance {{ $m->balance_after }} · {{ $m->created_at->diffForHumans() }}</span></li>
 @empty<li class="py-3 text-sm text-slate-500">No movements yet — adjust stock or receive a purchase order.</li>@endforelse</ul>
</div>
@endsection
