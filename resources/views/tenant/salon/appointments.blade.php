@extends('layouts.tenant') @section('title','Appointments')
@section('content')
<div class="flex flex-wrap items-end justify-between gap-3"><div><h1 class="page-title">Salon Appointments</h1><p class="page-sub">Calendar, packages, memberships and staff commission.</p></div>
<form method="GET" class="flex gap-2"><input type="date" name="date" value="{{ $date }}" class="input"><button class="btn-primary">View day</button></form></div>
<div class="mt-5 grid gap-3 sm:grid-cols-4">
<div class="stat-card"><p class="kpi-label">Appointments</p><p class="kpi-value">{{ $appointments->count() }}</p></div>
<div class="stat-card"><p class="kpi-label">Pending</p><p class="kpi-value">{{ $appointments->where('status','pending')->count() }}</p></div>
<div class="stat-card"><p class="kpi-label">Day value</p><p class="kpi-value">₹{{ number_format($appointments->whereNotIn('status',['cancelled','no_show'])->sum('price')) }}</p></div>
<div class="stat-card"><p class="kpi-label">Commission this month</p><p class="kpi-value">₹{{ number_format($commissionTotal) }}</p></div></div>
<section class="card mt-6 overflow-hidden"><h2 class="border-b p-4 font-bold">{{ \Carbon\Carbon::parse($date)->format('l, d M Y') }}</h2>
<div class="divide-y">@forelse($appointments as $a)<article class="flex flex-wrap items-center gap-3 p-4">
<div class="w-24"><b>{{ $a->starts_at->format('h:i A') }}</b><span class="block text-xs text-slate-400">{{ $a->duration_minutes }} min</span></div>
<div class="min-w-[180px] flex-1"><b>{{ $a->customer_name }}</b> · {{ $a->phone }}<span class="block text-sm text-slate-500">{{ $a->service_name }} with {{ $a->staff?->name ?? 'Any stylist' }} · ₹{{ number_format($a->price) }}@if($a->membership) · Membership {{ $a->membership->remaining() }} left @endif</span></div>
<span class="badge-indigo">{{ str_replace('_',' ',$a->status) }}</span>
<form method="POST" action="{{ route('tenant.appointments.status',[$tenant,$a]) }}" class="flex gap-2">@csrf
<select name="status" class="input !w-auto !py-1.5">@foreach(['pending','confirmed','in_progress','completed','cancelled','no_show'] as $s)<option @selected($a->status===$s)>{{ $s }}</option>@endforeach</select>
<button class="btn-secondary !py-1.5">Save</button></form></article>
@empty<p class="p-8 text-center text-slate-500">No appointments this day. Share your public booking page: <span class="font-mono">/{{ $tenant->slug }}/store</span></p>@endforelse</div></section>
<section class="card mt-6 p-5"><h2 class="font-bold">Next 7 days</h2><div class="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
@foreach($week as $day=>$items)<div class="rounded-xl bg-slate-50 p-3"><b>{{ \Carbon\Carbon::parse($day)->format('D d M') }}</b><p class="text-sm text-slate-500">{{ $items->count() }} appointments</p>
@foreach($items->take(4) as $a)<p class="mt-1 text-[13px]">{{ $a->starts_at->format('h:i A') }} {{ $a->service_name }}</p>@endforeach</div>@endforeach
@if($week->isEmpty())<p class="text-slate-500">No upcoming appointments.</p>@endif</div></section>
<div class="mt-6 grid gap-6 lg:grid-cols-2">
<section class="card p-5"><h2 class="font-bold">Packages</h2><div class="mt-3 space-y-3">@foreach($packages as $p)
<div class="flex items-center gap-3 rounded-xl bg-slate-50 p-3"><div class="flex-1"><b>{{ $p->name }}</b><span class="block text-sm text-slate-500">₹{{ number_format($p->price) }} · {{ $p->sessions }} sessions · {{ $p->validity_days }} days</span></div>
<form method="POST" action="{{ route('tenant.salon.packages.toggle',[$tenant,$p]) }}">@csrf<button class="btn-secondary !py-1.5">{{ $p->is_active?'Active':'Inactive' }}</button></form></div>@endforeach</div>
<form method="POST" action="{{ route('tenant.salon.packages.store',$tenant) }}" class="mt-4 grid gap-2 sm:grid-cols-2">@csrf
<input name="name" required placeholder="Package name" class="input"><input name="price" required type="number" min="0" placeholder="Price" class="input">
<input name="sessions" required type="number" min="1" placeholder="Sessions" class="input"><input name="validity_days" required type="number" min="1" placeholder="Validity days" class="input">
<input name="services" placeholder="Services, comma separated" class="input sm:col-span-2"><textarea name="description" placeholder="Description" class="input sm:col-span-2"></textarea>
<button class="btn-primary sm:col-span-2">Create package</button></form></section>
<section class="card p-5"><h2 class="font-bold">Memberships</h2><div class="mt-3 space-y-2">@forelse($memberships as $m)
<p class="rounded-xl bg-slate-50 p-3 text-sm"><b>{{ $m->customer_name }}</b> · {{ $m->package?->name }}<span class="block text-slate-500">{{ $m->remaining() }}/{{ $m->sessions_total }} sessions left · expires {{ $m->expires_at?->format('d M Y') }} · {{ $m->status }}</span></p>
@empty<p class="text-slate-500">No memberships sold yet.</p>@endforelse</div>
<form method="POST" action="{{ route('tenant.salon.memberships.store',$tenant) }}" class="mt-4 grid gap-2 sm:grid-cols-2">@csrf
<select name="salon_package_id" required class="input"><option value="">Choose package</option>@foreach($packages->where('is_active',true) as $p)<option value="{{ $p->id }}">{{ $p->name }} ₹{{ number_format($p->price) }}</option>@endforeach</select>
<input name="amount_paid" type="number" min="0" placeholder="Amount paid (blank = package price)" class="input">
<input name="customer_name" required placeholder="Customer name" class="input"><input name="phone" required placeholder="Mobile" class="input">
<button class="btn-primary sm:col-span-2">Sell membership</button></form></section></div>
<section class="card mt-6 p-5"><h2 class="font-bold">Staff commission</h2><p class="text-sm text-slate-500">Commission is earned automatically when an appointment is completed.</p>
<div class="mt-4 grid gap-3 md:grid-cols-2">@foreach($stylists as $staff)<form method="POST" action="{{ route('tenant.salon.commission',[$tenant,$staff]) }}" class="flex items-center gap-2 rounded-xl bg-slate-50 p-3">@csrf
<span class="flex-1"><b>{{ $staff->name }}</b><span class="block text-xs capitalize text-slate-500">{{ $staff->role }}</span></span>
<input name="commission_percent" type="number" step="0.5" min="0" max="100" value="{{ $staff->commission_percent ?? 0 }}" class="input !w-24"><span>%</span><button class="btn-secondary !py-1.5">Save</button></form>@endforeach</div>
<div class="mt-4 divide-y">@foreach($commissions as $c)<p class="flex justify-between py-2 text-sm"><span>{{ $c->staff?->name }} · {{ $c->earned_at->format('d M') }}</span><b>₹{{ number_format($c->amount) }} ({{ $c->percent }}%)</b></p>@endforeach</div></section>
@endsection
