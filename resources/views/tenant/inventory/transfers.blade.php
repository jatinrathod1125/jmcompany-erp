@extends('layouts.tenant')
@section('title', 'Stock Transfer')
@section('heading', '🔀 Stock Transfer (47)')
@section('content')

<div class="grid xl:grid-cols-3 gap-5">
 <div class="card p-5 sm:p-6 h-fit"><h3 class="font-extrabold text-lg">Transfer stock</h3>
  <form method="POST" action="{{ route('tenant.transfers.store', $tenant) }}" class="mt-4 space-y-3">@csrf
   <div><label class="label">Product</label><select name="product_id" required class="input">@foreach($products as $p)<option value="{{ $p->id }}">{{ $p->name }} ({{ $p->stock_qty ?? 0 }} {{ $p->unit }})</option>@endforeach</select></div>
   <div><label class="label">Qty</label><input name="qty" type="number" min="1" required class="input"></div>
   <div><label class="label">From branch</label><input name="from_branch" value="Main Store" required class="input"></div>
   <div><label class="label">To branch</label><input name="to_branch" placeholder="Branch 2" required class="input"></div>
   <button class="btn-primary w-full">Transfer</button></form></div>
 <div class="card p-5 sm:p-6 xl:col-span-2"><h3 class="font-extrabold text-lg">Transfer history</h3>
  <ul class="mt-3 divide-y divide-slate-50">@forelse($transfers as $t)
   <li class="py-3 text-sm"><span class="font-bold">{{ $t->qty }} × {{ $t->product?->name }}</span>
   <span class="text-slate-400"> {{ $t->from_branch }} → {{ $t->to_branch }} · {{ $t->created_at->diffForHumans() }}</span>
   <span class="ml-2 text-xs font-bold bg-emerald-50 text-emerald-600 rounded-full px-2 py-0.5">{{ $t->status }}</span></li>
  @empty<li class="py-4 text-slate-500 text-sm">No transfers yet.</li>@endforelse</ul></div>
</div>
@endsection
