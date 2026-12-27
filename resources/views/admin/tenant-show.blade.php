@extends('layouts.admin')
@section('title','Tenant Detail')
@section('heading','Tenant Detail')
@section('admin-content')

<div class="card flex flex-wrap items-center gap-4 p-5 sm:p-6">
  @if($tenant->logo_url)<img src="{{ $tenant->logo_url }}" class="h-14 w-14 rounded-xl object-cover ring-1 ring-slate-200" alt="">@endif
  <div class="min-w-0 flex-1">
    <h2 class="page-title">{{ $tenant->name }}</h2>
    <p class="mt-1 text-sm capitalize text-slate-500">{{ $tenant->business_type }} · /{{ $tenant->slug }} · {{ $tenant->city }} · joined {{ $tenant->created_at->format('d M Y') }}</p>
    <p class="text-sm text-slate-500">Owner: {{ $tenant->owner?->name }} ({{ $tenant->owner?->email }}) · Last login: {{ $lastLogin ? \Illuminate\Support\Carbon::parse($lastLogin)->diffForHumans() : 'never recorded' }}
      · Trial: {{ $tenant->trial_ends_at ? $tenant->trial_ends_at->format('d M Y') . ' (' . $tenant->trialDaysLeft() . ' days)' : '—' }}</p>
  </div>
  <form method="POST" action="{{ route('admin.tenants.impersonate',$tenant) }}" data-confirm="Enter {{ $tenant->name }} as owner?">@csrf
    <button class="btn-primary">Enter as Owner</button></form>
  <form method="POST" action="{{ route('admin.tenants.toggle',$tenant) }}" data-confirm="{{ $tenant->isSuspended()?'Activate':'Suspend' }} {{ $tenant->name }}?">@csrf
    <button class="btn-secondary">{{ $tenant->isSuspended()?'Activate':'Suspend' }}</button></form>
</div>

<div class="mt-5 grid grid-cols-2 gap-4 lg:grid-cols-4 xl:grid-cols-7">
  @foreach([['Users',$usage['users']],['Products',$usage['products']],['Customers',$usage['customers']],['Orders',$usage['orders']],['Orders 30d',$usage['orders_30d']],['Sales 30d','₹'.number_format($usage['sales_30d'])],['Invoices',$usage['invoices']]] as [$l,$v])
    <div class="card p-4"><p class="kpi-label">{{ $l }}</p><p class="kpi-value">{{ $v }}</p></div>
  @endforeach
</div>

<div class="mt-5 grid gap-5 xl:grid-cols-2">
  <div class="card p-5 sm:p-6">
    <h3 class="section-title">Plan & usage</h3>
    <p class="mt-2 text-sm text-slate-500">Current: <strong class="text-slate-900">{{ $tenant->plan?->name }}</strong> ₹{{ number_format($tenant->plan?->price ?? 0) }}/mo ·
      {{ $usage['users'] }}/{{ $tenant->plan?->max_users }} users · {{ $usage['products'] }}/{{ $tenant->plan?->max_products }} products</p>
    <form method="POST" action="{{ route('admin.tenants.plan',$tenant) }}" class="mt-3 flex gap-2">@csrf
      <select name="plan_id" class="input !w-auto">@foreach($plans as $plan)
        <option value="{{ $plan->id }}" @selected($tenant->plan_id===$plan->id)>{{ $plan->name }} ₹{{ number_format($plan->price) }}</option>@endforeach</select>
      <button class="btn-primary">Change Plan</button></form>
    <h4 class="mt-5 text-sm font-bold">Billing history</h4>
    <ul class="mt-2 divide-y divide-slate-50 text-sm">
      @forelse($payments as $p)<li class="flex justify-between py-2">
        <span>{{ $p->invoice_no }} · {{ $p->plan?->name }} · {{ $p->created_at->format('d M Y') }}</span>
        <span>₹{{ number_format($p->amount) }} <span class="badge-slate badge capitalize">{{ $p->status }}</span></span></li>
      @empty<li class="py-2 text-slate-400">No billing records yet.</li>@endforelse</ul>
    <h4 class="mt-5 text-sm font-bold">Staff</h4>
    <ul class="mt-2 divide-y divide-slate-50 text-sm">
      @foreach($tenant->users as $u)<li class="flex justify-between py-2"><span>{{ $u->name }} <span class="text-slate-400">{{ $u->email }}</span></span>
        <span class="capitalize text-slate-500">{{ $u->role }}{{ $u->last_login_at ? ' · ' . $u->last_login_at->diffForHumans() : '' }}</span></li>@endforeach</ul>
  </div>

  <div class="card p-5 sm:p-6">
    <h3 class="section-title">Support notes</h3>
    <form method="POST" action="{{ route('admin.tenants.note',$tenant) }}" class="mt-3">@csrf
      <textarea name="body" required rows="3" class="input" placeholder="Call notes, issue, promise date..."></textarea>
      <button class="btn-primary mt-2">Add Note</button></form>
    <ul class="mt-4 space-y-3 text-sm">
      @forelse($notes as $note)<li class="rounded-lg bg-slate-50 p-3">
        <p>{{ $note->body }}</p><p class="mt-1 text-[12px] text-slate-400">{{ $note->author?->name }} · {{ $note->created_at->diffForHumans() }}</p></li>
      @empty<li class="text-slate-400">No support notes yet.</li>@endforelse</ul>
    <h4 class="mt-5 text-sm font-bold">Recent orders</h4>
    <ul class="mt-2 divide-y divide-slate-50 text-sm">
      @forelse($recentOrders as $o)<li class="flex justify-between py-2">
        <span>#{{ $o->order_no ?? $o->id }} · {{ $o->created_at->format('d M, h:i A') }}</span>
        <span>₹{{ number_format($o->total) }} <span class="capitalize text-slate-400">{{ $o->status }}</span></span></li>
      @empty<li class="py-2 text-slate-400">No orders yet.</li>@endforelse</ul>
    <h4 class="mt-5 text-sm font-bold">Recent activity</h4>
    <ul class="mt-2 space-y-1.5 text-sm text-slate-500">
      @foreach($activities as $a)<li>{{ $a->description ?? $a->action }} <span class="text-[12px] text-slate-400">· {{ $a->created_at->diffForHumans() }}</span></li>@endforeach</ul>
  </div>
</div>
@endsection
