@extends('layouts.tenant')
@section('title', 'Low Stock Alerts')
@section('heading', 'Low Stock Alerts')
@section('content')

@if($products->isEmpty())
 <div class="card p-10 text-center"><span class="mx-auto grid h-11 w-11 place-items-center rounded-full bg-emerald-50 text-emerald-600">@include('partials.icon', ['name' => 'check', 'class' => 'h-6 w-6'])</span><h3 class="section-title !text-lg mt-3">All stock healthy!</h3>
 <p class="text-slate-500 text-sm mt-1">No product is below its alert level.</p></div>
@else
 <div class="card p-5 sm:p-6">
  <span class="badge-red">Low stock</span>
  <h2 class="page-title mt-2">{{ $products->count() }} items need reorder</h2>
  <p class="text-slate-500 text-sm mt-1">Create a purchase order before these run out.</p>
  <a href="{{ route('tenant.purchases.create', $tenant) }}" class="btn-primary mt-4 min-h-[44px]">@include('partials.icon', ['name' => 'plus', 'class' => 'h-4 w-4']) New Purchase Order</a>
 </div>
 <div class="grid sm:grid-cols-2 xl:grid-cols-3 gap-4 mt-5">@foreach($products as $p)
  <div class="card p-5 border-l-4 !border-l-rose-500">
   <p class="font-semibold text-slate-900">{{ $p->name }}</p><p class="text-xs text-slate-500">{{ $p->category?->name }}</p>
   <p class="kpi-value tabular-nums !text-rose-600">{{ $p->stock_qty }} <span class="text-sm font-normal text-slate-500">{{ $p->unit }} left</span></p>
   <div class="h-2 bg-slate-100 rounded-full mt-2"><div class="h-2 bg-rose-500 rounded-full" style="width: {{ $p->low_stock_alert ? min(100, $p->stock_qty / max(1,$p->low_stock_alert) * 100) : 0 }}%"></div></div>
   <p class="text-xs text-slate-500 mt-2">Alert level: {{ $p->low_stock_alert }} {{ $p->unit }}</p>
  </div>@endforeach</div>
@endif
@endsection
