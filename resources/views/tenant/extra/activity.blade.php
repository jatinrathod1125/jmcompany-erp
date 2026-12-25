@extends('layouts.tenant')
@section('title', 'Activity Log')
@section('heading', 'Activity Log')
@section('content')

<form method="GET" class="card p-4 flex flex-wrap gap-3">
    <input name="search" value="{{ request('search') }}" placeholder="Search activity..."
           class="input flex-1 min-w-[200px] min-h-[44px]">
    <select name="action" class="input !w-auto min-h-[44px]">
        <option value="">All actions</option>
        @foreach($actions as $action)
            <option value="{{ $action }}" @selected(request('action') === $action)>{{ ucfirst($action) }}</option>
        @endforeach
    </select>
    <button class="btn-primary min-h-[44px]">Filter</button>
</form>

<div class="card p-5 sm:p-6 mt-5">
    <ul class="space-y-4">
        @forelse($logs as $log)
            <li class="flex gap-3">
                <span class="mt-1.5 h-2 w-2 rounded-full bg-indigo-600 shrink-0"></span>
                <div class="min-w-0 flex-1">
                    <p class="text-sm font-semibold text-slate-900">{{ $log->description ?? $log->action }}</p>
                    <p class="text-xs text-slate-500">
                        <span class="badge-slate uppercase">{{ $log->action }}</span> ·
                        {{ $log->user?->name ?? 'System' }} ·
                        <time datetime="{{ $log->created_at->toIso8601String() }}"
                              title="{{ $log->created_at->format('l, d M Y, h:i:s A') }} IST">
                            {{ $log->created_at->format('d M Y · h:i A') }} IST</time>
                        ({{ $log->created_at->diffForHumans() }})
                    </p>
                </div>
            </li>
        @empty
            <li class="text-sm text-slate-500">No activity matches.</li>
        @endforelse
    </ul>
    <div class="mt-6">{{ $logs->links() }}</div>
</div>
@endsection
