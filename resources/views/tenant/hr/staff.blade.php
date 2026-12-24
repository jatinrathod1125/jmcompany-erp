@extends('layouts.tenant')
@section('title', 'Staff List')
@section('heading', '👥 Staff List (49)')
@section('content')

<div class="card p-5 sm:p-6">
 <div class="flex flex-wrap gap-3 items-center"><div><h3 class="font-extrabold text-lg">Team</h3>
 <p class="text-sm text-slate-500">Salary, today's shift and this month attendance</p></div>
 <a href="{{ route('tenant.staff.create', $tenant) }}" class="btn-primary ml-auto">+ Add Staff</a></div>
 <div class="mt-4 overflow-x-auto"><table class="w-full text-sm min-w-[820px]">
  <thead><tr class="text-left text-xs uppercase text-slate-400 border-b"><th class="py-3 pr-4">Name</th><th class="py-3 pr-4">Role</th><th class="py-3 pr-4">Shift today</th><th class="py-3 pr-4">Present (month)</th><th class="py-3">Monthly salary</th></tr></thead>
  <tbody>@foreach($staff as $u)<tr class="border-b border-slate-50">
   <td class="py-3.5 pr-4"><span class="flex items-center gap-3"><span class="h-9 w-9 rounded-full brand-gradient text-white grid place-items-center font-bold text-xs">{{ strtoupper(substr($u->name,0,1)) }}</span>
   <span><span class="font-semibold block">{{ $u->name }}</span><span class="text-xs text-slate-400">{{ $u->email }}</span></span></span></td>
   <td class="py-3.5 pr-4"><span class="text-xs font-bold uppercase bg-indigo-50 text-indigo-600 rounded-full px-2.5 py-1">{{ $u->role }}</span></td>
   <td class="py-3.5 pr-4">{{ $u->today_shift ? $u->today_shift->name.' ('.substr($u->today_shift->start_time,0,5).'–'.substr($u->today_shift->end_time,0,5).')' : '—' }}</td>
   <td class="py-3.5 pr-4 font-bold">{{ $u->present_days }} days</td>
   <td class="py-3.5"><form method="POST" action="{{ route('tenant.hr.salary', [$tenant,$u]) }}" class="flex gap-1">@csrf
    <input name="monthly_salary" type="number" min="0" value="{{ (int)$u->monthly_salary }}" class="input !w-28 !py-1.5">
    <input name="joining_date" type="date" value="{{ $u->joining_date?->format('Y-m-d') }}" class="input !w-36 !py-1.5 hidden lg:block">
    <button class="btn-primary !px-3 !py-1.5 text-xs">Save</button></form></td>
  </tr>@endforeach</tbody></table></div>
</div>
@endsection
