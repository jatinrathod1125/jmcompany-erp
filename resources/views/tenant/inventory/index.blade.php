@extends('layouts.tenant')
@section('title', 'Stock')
@section('heading', '📦 Stock (41)')
@section('content')

<div class="grid grid-cols-2 xl:grid-cols-4 gap-4">
 <div class="card p-5"><p class="text-xs font-bold uppercase tracking-wide text-slate-400">Products</p><p class="text-2xl sm:text-3xl font-extrabold mt-1.5">{{{{ $products->count() }}}}</p><p class="text-xs text-slate-500 mt-1">tracked items</p></div>
 <div class="card p-5"><p class="text-xs font-bold uppercase tracking-wide text-slate-400">Stock Value</p><p class="text-2xl sm:text-3xl font-extrabold mt-1.5">₹{{{{ number_format($stockValue) }}}}</p><p class="text-xs text-slate-500 mt-1">at cost price</p></div>
 <div class="card p-5"><p class="text-xs font-bold uppercase tracking-wide text-slate-400">Low Stock</p><p class="text-2xl sm:text-3xl font-extrabold mt-1.5">{{{{ $lowCount }}}}</p><p class="text-xs text-slate-500 mt-1">need reorder ⚠️</p></div>
 <div class="card p-5"><p class="text-xs font-bold uppercase tracking-wide text-slate-400">Total Units</p><p class="text-2xl sm:text-3xl font-extrabold mt-1.5">{{{{ number_format($products->sum('stock_qty')) }}}}</p><p class="text-xs text-slate-500 mt-1">in godown</p></div>
</div>
<div class="card p-5 sm:p-6 mt-5">
 <div class="flex flex-wrap gap-3 items-center">
  <h3 class="font-extrabold text-lg">Stock list</h3>
  <form class="ml-auto flex gap-2"><input name="search" value="{{ request('search') }}" placeholder="Search product..." class="input !w-52">
  <button class="btn-ghost">Search</button></form>
  <a href="{{ route('tenant.low-stock', $tenant) }}" class="btn-ghost">⚠️ Low Stock</a>
  <a href="{{ route('tenant.barcode', $tenant) }}" class="btn-primary">🏷️ Barcode Labels</a>
 </div>
 <div class="mt-4 overflow-x-auto"><table class="w-full text-sm min-w-[760px]">
  <thead><tr class="text-left text-xs uppercase text-slate-400 border-b">
   <th class="py-3 pr-4">Product</th><th class="py-3 pr-4">Category</th><th class="py-3 pr-4">Stock</th>
   <th class="py-3 pr-4">Alert at</th><th class="py-3 pr-4">Value</th><th class="py-3">Adjust (+ / −)</th></tr></thead>
  <tbody>@foreach($products as $p)
   <tr class="border-b border-slate-50 hover:bg-slate-50">
    <td class="py-3 pr-4 font-semibold">{{ $p->name }}<span class="block text-xs text-slate-400 font-normal">{{ $p->barcode ?? 'no barcode yet' }}</span></td>
    <td class="py-3 pr-4 text-slate-500">{{ $p->category?->name ?? '—' }}</td>
    <td class="py-3 pr-4"><span class="font-extrabold {{ ($p->stock_qty ?? 0) <= $p->low_stock_alert ? 'text-red-600' : 'text-emerald-600' }}">{{ $p->stock_qty ?? '—' }} {{ $p->unit }}</span></td>
    <td class="py-3 pr-4"><form method="POST" action="{{ route('tenant.stock.alert', [$tenant,$p]) }}" class="flex gap-1">@csrf
     <input name="low_stock_alert" type="number" min="0" value="{{ $p->low_stock_alert }}" class="input !w-20 !py-1.5"><button class="btn-ghost !px-3 !py-1.5 text-xs">Set</button></form></td>
    <td class="py-3 pr-4">₹{{ number_format(($p->stock_qty ?? 0) * $p->cost_price) }}</td>
    <td class="py-3"><form method="POST" action="{{ route('tenant.stock.adjust', [$tenant,$p]) }}" class="flex gap-1">@csrf
     <input name="qty" type="number" required placeholder="+10 / -2" class="input !w-24 !py-1.5">
     <input name="reason" placeholder="Reason" class="input !w-32 !py-1.5 hidden sm:block">
     <button class="btn-primary !px-3 !py-1.5 text-xs">Save</button></form></td>
   </tr>@endforeach</tbody></table></div>
</div>
<div class="card p-5 sm:p-6 mt-5"><h3 class="font-extrabold text-lg">Recent stock movements</h3>
 <ul class="mt-3 divide-y divide-slate-50">@forelse($movements as $m)
  <li class="py-2.5 flex flex-wrap gap-2 text-sm"><span class="font-bold {{ $m->qty >= 0 ? 'text-emerald-600' : 'text-red-600' }}">{{ $m->qty >= 0 ? '+' : '' }}{{ $m->qty }}</span>
  <span class="font-semibold">{{ $m->product?->name }}</span><span class="text-slate-400">{{ ucfirst($m->type) }} · {{ $m->reason }} · balance {{ $m->balance_after }} · {{ $m->created_at->diffForHumans() }}</span></li>
 @empty<li class="py-3 text-sm text-slate-500">No movements yet — adjust stock or receive a purchase order.</li>@endforelse</ul>
</div>
@endsection
