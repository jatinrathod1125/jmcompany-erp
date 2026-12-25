@extends('layouts.tenant')
@section('title', 'Staff List')
@section('heading', 'Staff List')
@section('content')

<div class="card p-5 sm:p-6">
 <div class="flex flex-wrap gap-3 items-center"><div><h3 class="section-title">Team</h3>
 <p class="text-sm text-slate-500">Salary, today's shift and this month attendance</p></div>
 <a href="{{ route('tenant.staff.create', $tenant) }}" class="btn-primary ml-auto min-h-[44px]">@include('partials.icon', ['name' => 'plus', 'class' => 'h-4 w-4']) Add Staff</a></div>
 <div class="mt-4 overflow-x-auto"><table class="w-full text-sm min-w-[820px]">
  <thead><tr><th class="th">Name</th><th class="th">Role</th><th class="th">Shift today</th><th class="th">Present (month)</th><th class="th">Monthly salary</th></tr></thead>
  <tbody>@foreach($staff as $u)<tr class="transition hover:bg-slate-50">
   <td class="td"><span class="flex items-center gap-3"><span class="h-9 w-9 rounded-full bg-indigo-600 text-white grid place-items-center font-bold text-xs">{{ strtoupper(substr($u->name,0,1)) }}</span>
   <span><span class="font-semibold block">{{ $u->name }}</span><span class="text-xs text-slate-500">{{ $u->email }}</span></span></span></td>
   <td class="td"><span class="badge-indigo uppercase">{{ $u->role }}</span></td>
   <td class="td">{{ $u->today_shift ? $u->today_shift->name.' ('.substr($u->today_shift->start_time,0,5).'–'.substr($u->today_shift->end_time,0,5).')' : '—' }}</td>
   <td class="td font-semibold text-slate-900 tabular-nums">{{ $u->present_days }} days</td>
   <td class="td"><form method="POST" action="{{ route('tenant.hr.salary', [$tenant,$u]) }}" class="flex gap-1">@csrf
    <input name="monthly_salary" type="number" min="0" value="{{ (int)$u->monthly_salary }}" class="input !w-28 !py-1.5 min-h-[44px]">
    <input name="joining_date" type="date" value="{{ $u->joining_date?->format('Y-m-d') }}" class="input !w-36 !py-1.5 hidden lg:block min-h-[44px]">
    <button class="btn-primary !px-3 !py-1.5 text-xs min-h-[44px]">Save</button></form></td>
  </tr>@endforeach</tbody></table></div>
</div>
@endsection
