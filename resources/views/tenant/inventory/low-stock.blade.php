@extends('layouts.tenant')
@section('title', 'Low Stock Alerts')
@section('heading', '⚠️ Low Stock Alerts (42)')
@section('content')

@if($products->isEmpty())
 <div class="card p-10 text-center"><p class="text-5xl">✅</p><h3 class="font-extrabold text-xl mt-3">All stock healthy!</h3>
 <p class="text-slate-500 text-sm mt-1">No product is below its alert level.</p></div>
@else
 <div class="rounded-3xl bg-gradient-to-r from-red-500 to-orange-500 text-white p-6 shadow-xl shadow-red-200">
  <h2 class="text-2xl font-extrabold">{{ $products->count() }} items need reorder</h2>
  <p class="text-red-100 text-sm mt-1">Create a purchase order before these run out.</p>
  <a href="{{ route('tenant.purchases.create', $tenant) }}" class="inline-block mt-4 bg-white text-red-600 font-bold rounded-xl px-5 py-2.5">+ New Purchase Order</a>
 </div>
 <div class="grid sm:grid-cols-2 xl:grid-cols-3 gap-4 mt-5">@foreach($products as $p)
  <div class="card p-5 border-l-4 !border-l-red-500">
   <p class="font-extrabold">{{ $p->name }}</p><p class="text-xs text-slate-400">{{ $p->category?->name }}</p>
   <p class="mt-3 text-3xl font-extrabold text-red-600">{{ $p->stock_qty }} <span class="text-sm text-slate-400">{{ $p->unit }} left</span></p>
   <div class="h-2 bg-slate-100 rounded-full mt-2"><div class="h-2 bg-red-500 rounded-full" style="width: {{ $p->low_stock_alert ? min(100, $p->stock_qty / max(1,$p->low_stock_alert) * 100) : 0 }}%"></div></div>
   <p class="text-xs text-slate-500 mt-2">Alert level: {{ $p->low_stock_alert }} {{ $p->unit }}</p>
  </div>@endforeach</div>
@endif
@endsection
