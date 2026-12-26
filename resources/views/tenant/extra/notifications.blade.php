@extends('layouts.tenant')
@section('title', 'Notifications')
@section('heading', 'Notifications')
@section('content')

<div class="flex flex-wrap items-center gap-3">
    <p class="text-slate-500 text-sm">
        Auto-generated from low stock, dues, birthdays and feedback.
        @if($unread)<span class="badge-indigo">{{ $unread }} unread</span>@endif
    </p>
    @if($unread)
        <form method="POST" action="{{ route('tenant.notifications.read-all', $tenant) }}" class="ml-auto">
            @csrf <button class="btn-secondary text-sm min-h-[44px]">@include('partials.icon', ['name' => 'check', 'class' => 'h-4 w-4']) Mark all read</button>
        </form>
    @endif
</div>

<div class="mt-5 space-y-3">
    @forelse($items as $item)
        <div class="card p-4 sm:p-5 flex gap-4 items-start {{ $item->read_at ? 'opacity-60' : 'border-l-4 !border-l-indigo-600' }}">
            <span class="grid h-10 w-10 shrink-0 place-items-center rounded-lg bg-indigo-50 text-indigo-600">@include('partials.icon', ['name' => ['low_stock' => 'cube', 'due' => 'wallet', 'birthday' => 'gift', 'feedback' => 'star'][$item->type] ?? 'bell', 'class' => 'h-5 w-5'])</span>
            <div class="flex-1 min-w-0">
                <p class="font-semibold text-slate-900">{{ $item->title }}
                    @unless($item->read_at)<span class="badge-indigo ml-1">NEW</span>@endunless
                </p>
                <p class="text-sm text-slate-500 mt-0.5">{{ $item->message }}</p>
                <p class="text-xs text-slate-500 mt-1">{{ $item->created_at->diffForHumans() }}</p>
            </div>
            <div class="flex flex-col sm:flex-row gap-2 shrink-0">
                @if($item->url)<a href="{{ $item->url }}" class="btn-secondary !px-3 text-sm text-center min-h-[44px]">Open</a>@endif
                @unless($item->read_at)
                    <form method="POST" action="{{ route('tenant.notifications.read', [$tenant, $item]) }}">
                        @csrf <button class="btn-secondary !px-3 text-sm w-full min-h-[44px]">@include('partials.icon', ['name' => 'check', 'class' => 'h-4 w-4']) Read</button>
                    </form>
                @endunless
            </div>
        </div>
    @empty
        <div class="card p-10 text-center">
            <span class="mx-auto grid h-11 w-11 place-items-center rounded-full bg-emerald-50 text-emerald-600">@include('partials.icon', ['name' => 'check', 'class' => 'h-6 w-6'])</span>
            <p class="section-title mt-3">All clear!</p>
            <p class="text-sm text-slate-500">No low stock, dues, birthdays or feedback right now.</p>
        </div>
    @endforelse
</div>
<div class="mt-5">{{ $items->links() }}</div>
@endsection
