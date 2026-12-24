@extends('layouts.tenant')
@section('title', 'Shifts')
@section('heading', '⏰ Shifts (51)')
@section('content')

<div class="grid xl:grid-cols-3 gap-5">
 <div class="space-y-5">
  <div class="card p-5"><h3 class="font-extrabold">Create shift</h3>
   <form method="POST" action="{{ route('tenant.shifts.store', $tenant) }}" class="mt-3 space-y-3">@csrf
    <input name="name" required placeholder="Morning" class="input">
    <div class="grid grid-cols-2 gap-2"><input name="start_time" type="time" required class="input"><input name="end_time" type="time" required class="input"></div>
    <button class="btn-primary w-full">+ Shift</button></form>
   <ul class="mt-4 space-y-2">@foreach($shifts as $s)
    <li class="flex justify-between bg-slate-50 rounded-xl px-4 py-2.5 text-sm"><b>{{ $s->name }}</b><span class="text-slate-500">{{ substr($s->start_time,0,5) }} – {{ substr($s->end_time,0,5) }}</span></li>@endforeach</ul></div>
  <div class="card p-5"><h3 class="font-extrabold">Assign shift</h3>
   <form method="POST" action="{{ route('tenant.shifts.assign', $tenant) }}" class="mt-3 space-y-3">@csrf
    <select name="user_id" required class="input">@foreach($staff as $u)<option value="{{ $u->id }}">{{ $u->name }} ({{ $u->role }})</option>@endforeach</select>
    <select name="shift_id" required class="input">@foreach($shifts as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select>
    <input name="date" type="date" value="{{ $date }}" required class="input">
    <button class="btn-primary w-full">Assign</button></form></div>
 </div>
 <div class="card p-5 sm:p-6 xl:col-span-2 h-fit">
  <form class="flex gap-2 items-center flex-wrap"><h3 class="font-extrabold text-lg">Who is on duty</h3>
   <input type="date" name="date" value="{{ $date }}" class="input !w-44 ml-auto"><button class="btn-ghost">View</button></form>
  <div class="grid sm:grid-cols-2 gap-4 mt-5">@forelse($assignments as $a)
   <div class="rounded-2xl bg-slate-50 border border-slate-100 p-4 flex gap-3">
    <span class="h-10 w-10 rounded-full brand-gradient text-white grid place-items-center font-bold text-xs">{{ strtoupper(substr($a->user?->name ?? '?',0,1)) }}</span>
    <div><p class="font-bold">{{ $a->user?->name }}</p><p class="text-sm text-slate-500">{{ $a->shift?->name }} · {{ substr($a->shift?->start_time ?? '',0,5) }}–{{ substr($a->shift?->end_time ?? '',0,5) }}</p></div></div>
  @empty<p class="text-slate-500 text-sm">No shift assigned for this date.</p>@endforelse</div>
 </div>
</div>
@endsection
