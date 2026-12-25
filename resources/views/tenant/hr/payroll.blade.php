@extends('layouts.tenant')
@section('title', 'Payroll')
@section('heading', 'Payroll')
@section('content')

<div class="card p-5 sm:p-6">
 <div class="flex flex-wrap gap-3 items-center"><div><h3 class="section-title">Salary — {{ $month }}</h3>
 <p class="text-sm text-slate-500">Net = salary × present/total days − advance + bonus</p></div>
 <form class="ml-auto flex gap-2"><input type="month" name="month" value="{{ $month }}" class="input !w-44 min-h-[44px]"><button class="btn-ghost min-h-[44px]">View</button></form></div>
 <form method="POST" action="{{ route('tenant.payroll.generate', $tenant) }}" class="mt-5">@csrf
  <input type="hidden" name="month" value="{{ $month }}">
  <div class="flex flex-wrap gap-2 items-end">@foreach($staff as $u)
   <label class="text-xs font-semibold text-slate-500">{{ $u->name }} bonus ₹
    <input name="bonus[{{ $u->id }}]" type="number" min="0" value="0" class="input !w-24 !py-1.5 mt-1 min-h-[44px]"></label>@endforeach
   <button class="btn-primary min-h-[44px]">@include('partials.icon', ['name' => 'cog', 'class' => 'h-4 w-4']) Generate Payroll</button></div>
 </form>
 <div class="mt-5 overflow-x-auto"><table class="w-full text-sm min-w-[820px]">
  <thead><tr><th class="th">Staff</th><th class="th">Basic</th><th class="th">Present</th><th class="th">Advance</th><th class="th">Bonus</th><th class="th">Net salary</th><th class="th !text-right">Status</th></tr></thead>
  <tbody>@forelse($payrolls as $p)<tr class="transition hover:bg-slate-50">
   <td class="td font-semibold">{{ $p->user?->name }}<span class="block text-xs text-slate-500 font-normal uppercase">{{ $p->user?->role }}</span></td>
   <td class="td">₹{{ number_format($p->basic_salary) }}</td>
   <td class="td">{{ $p->present_days }}/{{ $p->total_days }}</td>
   <td class="td text-rose-600 tabular-nums">−₹{{ number_format($p->advance_deducted) }}</td>
   <td class="td text-emerald-600 tabular-nums">+₹{{ number_format($p->bonus) }}</td>
   <td class="td font-semibold text-slate-900 tabular-nums">₹{{ number_format($p->net_salary) }}</td>
   <td class="td text-right">@if($p->status==='paid')<span class="badge-green">PAID</span>
    @elseif(auth()->user()->hasPermission('payroll.pay'))<form method="POST" action="{{ route('tenant.payroll.pay', [$tenant,$p]) }}">@csrf<button class="btn-primary !px-3 !py-1.5 text-xs min-h-[44px]">Mark Paid</button></form>@else<span class="text-xs text-slate-400">Owner pays</span>@endif</td>
  </tr>@empty<tr><td colspan="7" class="td !py-8 text-center text-slate-500">No payroll for {{ $month }} yet — generate above.</td></tr>@endforelse</tbody></table></div>
 @if($payrolls->count())<p class="mt-4 font-semibold text-slate-900">Total payout: ₹{{ number_format($payrolls->sum('net_salary')) }}</p>@endif
</div>
@endsection
