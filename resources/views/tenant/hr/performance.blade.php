@extends('layouts.tenant')
@section('title', 'Performance')
@section('heading', '🏆 Staff Performance (54)')
@section('content')

<div class="grid sm:grid-cols-2 xl:grid-cols-3 gap-4">@foreach($rows as $i => $u)
 <div class="card p-5 {{ $i===0 && $u->sales > 0 ? 'ring-2 ring-amber-300' : '' }}">
  <div class="flex gap-3 items-center"><span class="h-11 w-11 rounded-full brand-gradient text-white grid place-items-center font-extrabold">{{ strtoupper(substr($u->name,0,1)) }}</span>
  <div><p class="font-extrabold">{{ $u->name }} @if($i===0 && $u->sales > 0)🏆@endif</p><p class="text-xs text-slate-400 uppercase">{{ $u->role }}</p></div>
  <span class="ml-auto text-xs font-bold bg-indigo-50 text-indigo-600 rounded-full px-2.5 py-1">{{ $u->present_days }} days present</span></div>
  <div class="grid grid-cols-3 gap-2 mt-4 text-center">
   <div class="bg-slate-50 rounded-xl py-3"><p class="font-extrabold">{{ $u->order_count }}</p><p class="text-[11px] text-slate-400 uppercase font-bold">Orders</p></div>
   <div class="bg-slate-50 rounded-xl py-3"><p class="font-extrabold">₹{{ number_format($u->sales) }}</p><p class="text-[11px] text-slate-400 uppercase font-bold">Sales</p></div>
   <div class="bg-slate-50 rounded-xl py-3"><p class="font-extrabold">₹{{ number_format($u->avg_bill) }}</p><p class="text-[11px] text-slate-400 uppercase font-bold">Avg bill</p></div>
  </div>
 </div>@endforeach</div>
<p class="text-sm text-slate-500 mt-4">This month POS orders handled per staff member.</p>
@endsection
