@extends('layouts.tenant')
@section('title', 'Payroll')
@section('heading', '💰 Payroll (52)')
@section('content')

<div class="card p-5 sm:p-6">
 <div class="flex flex-wrap gap-3 items-center"><div><h3 class="font-extrabold text-lg">Salary — {{ $month }}</h3>
 <p class="text-sm text-slate-500">Net = salary × present/total days − advance + bonus</p></div>
 <form class="ml-auto flex gap-2"><input type="month" name="month" value="{{ $month }}" class="input !w-44"><button class="btn-ghost">View</button></form></div>
 <form method="POST" action="{{ route('tenant.payroll.generate', $tenant) }}" class="mt-5">@csrf
  <input type="hidden" name="month" value="{{ $month }}">
  <div class="flex flex-wrap gap-2 items-end">@foreach($staff as $u)
   <label class="text-xs font-semibold text-slate-500">{{ $u->name }} bonus ₹
    <input name="bonus[{{ $u->id }}]" type="number" min="0" value="0" class="input !w-24 !py-1.5 mt-1"></label>@endforeach
   <button class="btn-primary">⚙️ Generate Payroll</button></div>
 </form>
 <div class="mt-5 overflow-x-auto"><table class="w-full text-sm min-w-[820px]">
  <thead><tr class="text-left text-xs uppercase text-slate-400 border-b"><th class="py-3 pr-4">Staff</th><th class="py-3 pr-4">Basic</th><th class="py-3 pr-4">Present</th><th class="py-3 pr-4">Advance</th><th class="py-3 pr-4">Bonus</th><th class="py-3 pr-4">Net salary</th><th class="py-3 text-right">Status</th></tr></thead>
  <tbody>@forelse($payrolls as $p)<tr class="border-b border-slate-50">
   <td class="py-3.5 pr-4 font-semibold">{{ $p->user?->name }}<span class="block text-xs text-slate-400 font-normal uppercase">{{ $p->user?->role }}</span></td>
   <td class="py-3.5 pr-4">₹{{ number_format($p->basic_salary) }}</td>
   <td class="py-3.5 pr-4">{{ $p->present_days }}/{{ $p->total_days }}</td>
   <td class="py-3.5 pr-4 text-red-600">−₹{{ number_format($p->advance_deducted) }}</td>
   <td class="py-3.5 pr-4 text-emerald-600">+₹{{ number_format($p->bonus) }}</td>
   <td class="py-3.5 pr-4 font-extrabold text-indigo-600">₹{{ number_format($p->net_salary) }}</td>
   <td class="py-3.5 text-right">@if($p->status==='paid')<span class="text-xs font-bold bg-emerald-50 text-emerald-600 rounded-full px-2.5 py-1">PAID ✅</span>
    @else<form method="POST" action="{{ route('tenant.payroll.pay', [$tenant,$p]) }}">@csrf<button class="btn-primary !px-3 !py-1.5 text-xs">Mark Paid</button></form>@endif</td>
  </tr>@empty<tr><td colspan="7" class="py-8 text-center text-slate-500">No payroll for {{ $month }} yet — generate above.</td></tr>@endforelse</tbody></table></div>
 @if($payrolls->count())<p class="mt-4 font-extrabold">Total payout: ₹{{ number_format($payrolls->sum('net_salary')) }}</p>@endif
</div>
@endsection
