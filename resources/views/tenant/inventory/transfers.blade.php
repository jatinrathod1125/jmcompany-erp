@extends('layouts.tenant')
@section('title', 'Stock Transfer')
@section('heading', 'Stock Transfer')
@section('content')

<div class="grid xl:grid-cols-3 gap-5">
 <div class="card p-5 sm:p-6 h-fit"><h3 class="section-title">Transfer stock</h3>
  <form method="POST" action="{{ route('tenant.transfers.store', $tenant) }}" class="mt-4 space-y-3">@csrf
   <div><label class="label">Product</label><select name="product_id" required class="input min-h-[44px]">@foreach($products as $p)<option value="{{ $p->id }}">{{ $p->name }} ({{ $p->stock_qty ?? 0 }} {{ $p->unit }})</option>@endforeach</select></div>
   <div><label class="label">Qty</label><input name="qty" type="number" min="1" required class="input min-h-[44px]"></div>
   <div><label class="label">From branch</label><input name="from_branch" value="Main Store" required class="input min-h-[44px]"></div>
   <div><label class="label">To branch</label><input name="to_branch" placeholder="Branch 2" required class="input min-h-[44px]"></div>
   <button class="btn-primary w-full min-h-[44px]">Transfer</button></form></div>
 <div class="card p-5 sm:p-6 xl:col-span-2"><h3 class="section-title">Transfer history</h3>
  <ul class="mt-3 divide-y divide-slate-100">@forelse($transfers as $t)
   <li class="py-3 text-sm"><span class="font-semibold text-slate-900 tabular-nums">{{ $t->qty }} × {{ $t->product?->name }}</span>
   <span class="text-slate-500"> {{ $t->from_branch }} → {{ $t->to_branch }} · {{ $t->created_at->diffForHumans() }}</span>
   <span class="ml-2 {{ $t->status === 'reversed' ? 'badge-red' : 'badge-green' }}">{{ $t->status }}</span>
   @if($t->status !== 'reversed' && \Illuminate\Support\Facades\Route::has('tenant.transfers.destroy'))
   <form method="POST" action="{{ route('tenant.transfers.destroy', [$tenant, $t]) }}" class="inline" onsubmit="return confirm('Reverse this transfer?')">@csrf @method('DELETE')
    <button class="ml-2 text-[13px] font-semibold text-rose-600 hover:text-rose-700">Reverse</button></form>
   @endif</li>
  @empty<li class="py-4 text-slate-500 text-sm">No transfers yet.</li>@endforelse</ul>
  @if(!empty($branchStocks) && $branchStocks->isNotEmpty())
  <h3 class="section-title mt-6">Branch stock</h3>
  <ul class="mt-3 divide-y divide-slate-100">
   @foreach($branchStocks as $bs)<li class="py-3 text-sm"><span class="font-semibold text-slate-900">{{ $bs->branch }}</span>
   <span class="text-slate-500"> · {{ $bs->product?->name }} · {{ $bs->qty }} {{ $bs->product?->unit }}</span></li>@endforeach
  </ul>@endif</div>
</div>
@endsection
