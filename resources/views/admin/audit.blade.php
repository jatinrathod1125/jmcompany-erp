@extends('layouts.admin')
@section('title','Audit Log')
@section('heading','Audit Log')
@section('admin-content')

<div class="card p-5 sm:p-6">
  <form method="GET" class="flex gap-2">
    <input name="q" value="{{ request('q') }}" placeholder="Search action or description..." class="input !w-72">
    <button class="btn-primary">Search</button></form>
  <ul class="mt-4 divide-y divide-slate-50 text-sm">
  @forelse($logs as $log)<li class="flex flex-wrap gap-x-3 gap-y-1 py-3">
    <span class="badge-indigo badge font-mono">{{ $log->action }}</span>
    <span class="min-w-0 flex-1">{{ $log->description }}
      <span class="block text-[12px] text-slate-400">{{ $log->actor?->name ?? 'System' }}{{ $log->tenant ? ' · '.$log->tenant->name : '' }}{{ $log->ip_address ? ' · '.$log->ip_address : '' }}</span></span>
    <span class="whitespace-nowrap text-[12px] text-slate-400">{{ $log->created_at->diffForHumans() }}</span></li>
  @empty<li class="py-8 text-center text-slate-400">No audit entries yet. Admin actions (impersonate, billing, plans, settings) land here.</li>@endforelse</ul>
  <div class="mt-4">{{ $logs->links() }}</div>
</div>
<div class="card mt-5 p-5 sm:p-6"><h3 class="section-title">Recent tenant activity</h3>
  <ul class="mt-2 divide-y divide-slate-50 text-sm">
  @foreach($activities as $a)<li class="py-2.5">{{ $a->description ?? $a->action }}
    <span class="block text-[12px] text-slate-400">{{ $a->tenant?->name ?? 'Platform' }} · {{ $a->user?->name ?? 'System' }} · {{ $a->created_at->diffForHumans() }}</span></li>@endforeach</ul>
</div>
@endsection
