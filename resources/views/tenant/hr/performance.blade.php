@extends('layouts.tenant')
@section('title', 'Performance')
@section('heading', 'Staff Performance')
@section('content')

<div class="grid sm:grid-cols-2 xl:grid-cols-3 gap-4">@foreach($rows as $i => $u)
 <div class="card p-5 {{ $i===0 && $u->sales > 0 ? 'ring-1 ring-indigo-200' : '' }}">
  <div class="flex gap-3 items-center"><span class="h-11 w-11 rounded-full bg-indigo-600 text-white grid place-items-center font-bold">{{ strtoupper(substr($u->name,0,1)) }}</span>
  <div><p class="font-semibold text-slate-900 flex items-center gap-1.5">{{ $u->name }} @if($i===0 && $u->sales > 0)<span class="text-indigo-600">@include('partials.icon', ['name' => 'star', 'class' => 'h-4 w-4'])</span>@endif</p><p class="text-xs text-slate-500 uppercase">{{ $u->role }}</p></div>
  <span class="ml-auto badge-indigo">{{ $u->present_days }} days present</span></div>
  <div class="grid grid-cols-3 gap-2 mt-4 text-center">
   <div class="rounded-lg border border-slate-100 bg-slate-50 px-2 py-3"><p class="font-semibold text-slate-900 tabular-nums">{{ $u->order_count }}</p><p class="text-[11px] text-slate-500 uppercase font-medium">Orders</p></div>
   <div class="rounded-lg border border-slate-100 bg-slate-50 px-2 py-3"><p class="font-semibold text-slate-900 tabular-nums">₹{{ number_format($u->sales) }}</p><p class="text-[11px] text-slate-500 uppercase font-medium">Sales</p></div>
   <div class="rounded-lg border border-slate-100 bg-slate-50 px-2 py-3"><p class="font-semibold text-slate-900 tabular-nums">₹{{ number_format($u->avg_bill) }}</p><p class="text-[11px] text-slate-500 uppercase font-medium">Avg bill</p></div>
  </div>
 </div>@endforeach</div>
<p class="text-sm text-slate-500 mt-4">This month POS orders handled per staff member.</p>
@endsection
