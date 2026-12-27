@extends('layouts.admin')
@section('title','Tenants')
@section('heading','Tenants')
@section('admin-content')

<div class="card p-5 sm:p-6">
  <form method="GET" class="flex flex-wrap gap-2">
    <input name="q" value="{{ request('q') }}" placeholder="Search name, slug, city..." class="input !w-64">
    <select name="status" class="input !w-auto"><option value="">All status</option>
      @foreach(['active','suspended'] as $s)<option value="{{ $s }}" @selected(request('status')===$s)>{{ ucfirst($s) }}</option>@endforeach</select>
    <select name="plan" class="input !w-auto"><option value="">All plans</option>
      @foreach($plans as $plan)<option value="{{ $plan->slug }}" @selected(request('plan')===$plan->slug)>{{ $plan->name }}</option>@endforeach</select>
    <button class="btn-primary">Filter</button>
  </form>
  <div class="mt-4 overflow-x-auto"><table class="w-full min-w-[820px] text-sm">
    <thead><tr><th class="th">Business</th><th class="th">Type</th><th class="th">Plan</th><th class="th">Users</th><th class="th">Products</th><th class="th">Orders</th><th class="th">Trial</th><th class="th">Status</th><th class="th text-right">Action</th></tr></thead>
    <tbody>
    @forelse($tenants as $tenant)
      <tr class="hover:bg-slate-50">
        <td class="td"><a class="font-semibold text-indigo-600" href="{{ route('admin.tenants.show',$tenant) }}">{{ $tenant->name }}</a>
          <span class="block font-mono text-[12px] text-slate-400">/{{ $tenant->slug }} · {{ $tenant->city }}</span></td>
        <td class="td capitalize">{{ $tenant->business_type }}</td>
        <td class="td">{{ $tenant->plan?->name ?? 'Free' }}<span class="block text-[12px] text-slate-400">₹{{ number_format($tenant->plan?->price ?? 0) }}/mo</span></td>
        <td class="td">{{ $tenant->users_count }}</td><td class="td">{{ $tenant->products_count }}</td><td class="td">{{ $tenant->orders_count }}</td>
        <td class="td">{{ $tenant->trial_ends_at ? $tenant->trial_ends_at->format('d M Y') : '—' }}</td>
        <td class="td"><span class="{{ $tenant->status==='active'?'badge-green':'badge-red' }} badge capitalize">{{ $tenant->status }}</span></td>
        <td class="td whitespace-nowrap text-right">
          <form method="POST" class="inline" action="{{ route('admin.tenants.impersonate',$tenant) }}" data-confirm="Enter {{ $tenant->name }} as owner?">@csrf
            <button class="mr-3 font-semibold text-slate-600">Enter</button></form>
          <form method="POST" class="inline" action="{{ route('admin.tenants.toggle',$tenant) }}" data-confirm="{{ $tenant->isSuspended()?'Activate':'Suspend' }} {{ $tenant->name }}?">@csrf
            <button class="font-semibold {{ $tenant->isSuspended()?'text-emerald-600':'text-rose-600' }}">{{ $tenant->isSuspended()?'Activate':'Suspend' }}</button></form>
        </td></tr>
    @empty<tr><td colspan="9" class="td py-10 text-center text-slate-400">No tenants found.</td></tr>@endforelse
    </tbody></table></div>
  <div class="mt-4">{{ $tenants->links() }}</div>
</div>
@endsection
