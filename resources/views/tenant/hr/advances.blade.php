@extends('layouts.tenant')
@section('title', 'Salary Advance')
@section('heading', '💸 Salary Advance (53)')
@section('content')

<div class="grid xl:grid-cols-3 gap-5">
 <div class="card p-5 sm:p-6 h-fit"><h3 class="font-extrabold text-lg">Give advance</h3>
  <p class="text-sm text-slate-500">Auto-deducted in that month payroll.</p>
  <form method="POST" action="{{ route('tenant.advances.store', $tenant) }}" class="mt-4 space-y-3">@csrf
   <select name="user_id" required class="input">@foreach($staff as $u)<option value="{{ $u->id }}">{{ $u->name }}</option>@endforeach</select>
   <input name="amount" type="number" min="1" required placeholder="Amount ₹" class="input">
   <input name="date" type="date" value="{{ today()->toDateString() }}" required class="input">
   <input name="reason" placeholder="Reason (home repair...)" class="input">
   <button class="btn-primary w-full">Record Advance</button></form></div>
 <div class="card p-5 sm:p-6 xl:col-span-2"><h3 class="font-extrabold text-lg">Advance history</h3>
  <ul class="mt-3 divide-y divide-slate-50">@forelse($advances as $a)
   <li class="py-3 flex flex-wrap gap-2 text-sm"><span class="font-extrabold">₹{{ number_format($a->amount) }}</span>
   <span class="font-semibold">{{ $a->user?->name }}</span><span class="text-slate-400">{{ $a->date->format('d M Y') }} · {{ $a->reason }}</span>
   <span class="ml-auto text-xs font-bold uppercase rounded-full px-2.5 py-1 {{ $a->status==='recovered' ? 'bg-emerald-50 text-emerald-600' : 'bg-amber-50 text-amber-600' }}">{{ $a->status }}</span></li>
  @empty<li class="py-4 text-slate-500 text-sm">No advances yet.</li>@endforelse</ul></div>
</div>
@endsection
