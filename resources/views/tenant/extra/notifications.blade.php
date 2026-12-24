@extends('layouts.tenant')
@section('title', 'Notifications')
@section('heading', '🔔 Notifications (62)')
@section('content')

<div class="flex flex-wrap items-center gap-3">
    <p class="text-slate-500 text-sm">
        Auto-generated from low stock, dues, birthdays and feedback.
        @if($unread)<b class="text-indigo-600">{{ $unread }} unread</b>@endif
    </p>
    @if($unread)
        <form method="POST" action="{{ route('tenant.notifications.read-all', $tenant) }}" class="ml-auto">
            @csrf <button class="btn-ghost !py-2 text-sm">Mark all read</button>
        </form>
    @endif
</div>

<div class="mt-5 space-y-3">
    @forelse($items as $item)
        <div class="card p-4 sm:p-5 flex gap-4 items-start {{ $item->read_at ? 'opacity-60' : 'border-l-4 !border-l-indigo-500' }}">
            <span class="text-2xl">{{ ['low_stock' => '📦', 'due' => '📒', 'birthday' => '🎂', 'feedback' => '💬'][$item->type] ?? '🔔' }}</span>
            <div class="flex-1 min-w-0">
                <p class="font-bold">{{ $item->title }}
                    @unless($item->read_at)<span class="text-[10px] font-bold bg-indigo-600 text-white rounded-full px-2 py-0.5 ml-1">NEW</span>@endunless
                </p>
                <p class="text-sm text-slate-500 mt-0.5">{{ $item->message }}</p>
                <p class="text-xs text-slate-400 mt-1">{{ $item->created_at->diffForHumans() }}</p>
            </div>
            <div class="flex flex-col sm:flex-row gap-2 shrink-0">
                @if($item->url)<a href="{{ $item->url }}" class="btn-ghost !px-3 !py-1.5 text-sm text-center">Open</a>@endif
                @unless($item->read_at)
                    <form method="POST" action="{{ route('tenant.notifications.read', [$tenant, $item]) }}">
                        @csrf <button class="btn-ghost !px-3 !py-1.5 text-sm w-full">Read ✓</button>
                    </form>
                @endunless
            </div>
        </div>
    @empty
        <div class="card p-10 text-center">
            <p class="text-4xl">🎉</p>
            <p class="font-bold mt-2">All clear!</p>
            <p class="text-sm text-slate-500">No low stock, dues, birthdays or feedback right now.</p>
        </div>
    @endforelse
</div>
@endsection
