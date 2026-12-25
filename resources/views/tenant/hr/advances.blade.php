@extends('layouts.tenant')
@section('title', 'Salary Advance')
@section('heading', 'Salary Advance')
@section('content')

<div class="grid xl:grid-cols-3 gap-5">
 <div class="card p-5 sm:p-6 h-fit"><h3 class="section-title">Give advance</h3>
  <p class="text-sm text-slate-500">Auto-deducted in that month payroll.</p>
  <form method="POST" action="{{ route('tenant.advances.store', $tenant) }}" class="mt-4 space-y-3">@csrf
   <select name="user_id" required class="input min-h-[44px]">@foreach($staff as $u)<option value="{{ $u->id }}">{{ $u->name }}</option>@endforeach</select>
   <input name="amount" type="number" min="1" required placeholder="Amount ₹" class="input min-h-[44px]">
   <input name="date" type="date" value="{{ today()->toDateString() }}" required class="input min-h-[44px]">
   <input name="reason" placeholder="Reason (home repair...)" class="input min-h-[44px]">
   <button class="btn-primary w-full min-h-[44px]">Record Advance</button></form></div>
 <div class="card p-5 sm:p-6 xl:col-span-2"><h3 class="section-title">Advance history</h3>
  <ul class="mt-3 divide-y divide-slate-100">@forelse($advances as $a)
   <li class="py-3 flex flex-wrap gap-2 text-sm"><span class="font-semibold text-slate-900 tabular-nums">₹{{ number_format($a->amount) }}</span>
   <span class="font-semibold">{{ $a->user?->name }}</span><span class="text-slate-500">{{ $a->date->format('d M Y') }} · {{ $a->reason }}</span>
   <span class="ml-auto {{ $a->status==='recovered' ? 'badge-green' : 'badge-amber' }} uppercase">{{ $a->status }}</span></li>
  @empty<li class="py-4 text-slate-500 text-sm">No advances yet.</li>@endforelse</ul></div>
</div>
@endsection
