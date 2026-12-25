@extends('layouts.tenant')
@section('title', 'Attendance')
@section('heading', 'Attendance')
@section('content')

<div class="card p-5 sm:p-6">
 <form class="flex flex-wrap gap-2 items-center"><label class="label !mb-0">Date</label>
  <input type="date" name="date" value="{{ $date }}" class="input !w-44 min-h-[44px]"><button class="btn-ghost min-h-[44px]">View</button></form>
 <form method="POST" action="{{ route('tenant.attendance.store', $tenant) }}" class="mt-5">@csrf
  <input type="hidden" name="date" value="{{ $date }}">
  <div class="overflow-x-auto"><table class="w-full text-sm min-w-[680px]">
   <thead><tr><th class="th">Staff</th><th class="th">Status</th><th class="th">Check in</th><th class="th">Check out</th></tr></thead>
   <tbody>@foreach($staff as $u)@php($a = $marked[$u->id] ?? null)
    <tr class="transition hover:bg-slate-50"><td class="td font-semibold">{{ $u->name }} <span class="badge-slate uppercase ml-1">{{ $u->role }}</span></td>
    <td class="td"><select name="status[{{ $u->id }}]" class="input !w-36 !py-1.5 min-h-[44px]">
     @foreach(['present'=>'Present','absent'=>'Absent','half'=>'Half day','leave'=>'Leave'] as $v=>$label)
      <option value="{{ $v }}" @selected(($a?->status ?? 'present') === $v)>{{ $label }}</option>@endforeach</select></td>
    <td class="td"><input type="time" name="check_in[{{ $u->id }}]" value="{{ $a?->check_in ? substr($a->check_in,0,5) : '09:00' }}" class="input !w-32 !py-1.5 min-h-[44px]"></td>
    <td class="td"><input type="time" name="check_out[{{ $u->id }}]" value="{{ $a?->check_out ? substr($a->check_out,0,5) : '18:00' }}" class="input !w-32 !py-1.5 min-h-[44px]"></td></tr>
   @endforeach</tbody></table></div>
  <button class="btn-primary mt-5 min-h-[44px]">Save Attendance</button>
 </form>
</div>
<div class="card p-5 sm:p-6 mt-5"><h3 class="section-title">Recent attendance</h3>
 <ul class="mt-3 divide-y divide-slate-100">@foreach($history as $a)
  <li class="py-2.5 text-sm flex flex-wrap gap-2"><span class="font-semibold">{{ $a->user?->name }}</span>
  <span class="text-slate-500">{{ $a->date->format('d M') }} · {{ ucfirst($a->status) }} @if($a->check_in)· {{ substr($a->check_in,0,5) }}–{{ substr($a->check_out ?? '',0,5) }}@endif</span></li>
 @endforeach</ul></div>
@endsection
