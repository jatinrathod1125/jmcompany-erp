@extends('layouts.tenant')
@section('title', 'Wastage')
@section('heading', '🗑️ Wastage Log (46)')
@section('content')

<div class="grid xl:grid-cols-3 gap-5">
 <div class="card p-5 sm:p-6 h-fit"><h3 class="font-extrabold text-lg">Record wastage</h3>
  <p class="text-sm text-slate-500">This month loss: <b class="text-red-600">₹{{ number_format($monthLoss) }}</b></p>
  <form method="POST" action="{{ route('tenant.wastage.store', $tenant) }}" class="mt-4 space-y-3">@csrf
   <div><label class="label">Product</label><select name="product_id" required class="input">@foreach($products as $p)<option value="{{ $p->id }}">{{ $p->name }} ({{ $p->stock_qty ?? 0 }} {{ $p->unit }})</option>@endforeach</select></div>
   <div><label class="label">Qty wasted</label><input name="qty" type="number" min="1" required class="input"></div>
   <div><label class="label">Reason</label><select name="reason" class="input"><option>Expired</option><option>Damaged</option><option>Spoiled</option><option>Burnt / cooking loss</option><option>Other</option></select></div>
   <button class="btn-primary w-full">Save Wastage</button></form></div>
 <div class="card p-5 sm:p-6 xl:col-span-2"><h3 class="font-extrabold text-lg">Recent wastage</h3>
  <ul class="mt-3 divide-y divide-slate-50">@forelse($logs as $log)
   <li class="py-3 flex flex-wrap gap-2 text-sm"><span class="font-bold text-red-600">−{{ $log->qty }}</span>
   <span class="font-semibold">{{ $log->product?->name }}</span><span class="text-slate-400">{{ $log->reason }} · loss ₹{{ number_format($log->cost_loss) }} · {{ $log->created_at->diffForHumans() }}</span></li>
  @empty<li class="py-4 text-slate-500 text-sm">No wastage recorded. Good!</li>@endforelse</ul></div>
</div>
@endsection
