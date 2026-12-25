@extends('layouts.tenant')
@section('title', 'Feedback')
@section('heading', 'Customer Feedback')
@section('content')

<div class="grid lg:grid-cols-3 gap-5 items-start">
    <div class="card p-6 text-center">
        <p class="text-5xl font-bold tracking-tight text-slate-900">{{ $avg }}</p>
        <p class="mt-1 flex items-center justify-center gap-0.5 text-amber-500" aria-label="{{ $avg }} out of 5 stars">@for($i = 0; $i < round($avg); $i++)@include('partials.icon', ['name' => 'star', 'class' => 'h-5 w-5'])@endfor<span class="flex gap-0.5 text-slate-300">@for($i = 0; $i < 5 - round($avg); $i++)@include('partials.icon', ['name' => 'star', 'class' => 'h-5 w-5'])@endfor</span></p>
        <p class="text-sm text-slate-500 mt-1">{{ $total }} reviews</p>
        <div class="mt-5 text-left">
            <label class="label">Public feedback link (QR / counter par muko)</label>
            <div class="flex flex-col gap-2 sm:flex-row">
                <input id="feedback-link" readonly value="{{ $publicUrl }}" class="input text-sm">
                <button class="btn-secondary min-h-[44px] shrink-0" onclick="navigator.clipboard.writeText(document.getElementById('feedback-link').value);this.textContent='Copied!'">Copy</button>
            </div>
            <img class="mx-auto mt-4 rounded-xl border border-slate-200" width="180" height="180" alt="Feedback QR"
                 src="https://api.qrserver.com/v1/create-qr-code/?size=180x180&data={{ urlencode($publicUrl) }}">
        </div>
    </div>

    <div class="lg:col-span-2 space-y-3">
        @forelse($feedbacks as $f)
            <div class="card p-5 {{ $f->is_read ? '' : 'ring-2 ring-indigo-600' }}">
                <div class="flex items-start justify-between gap-3">
                    <div><p class="flex flex-wrap items-center gap-2 font-semibold text-slate-900">{{ $f->name ?? 'Guest' }}
                        <span class="badge-amber">{{ $f->rating }} / 5</span></p>
                        <p class="text-xs text-slate-400">{{ $f->created_at->diffForHumans() }} · {{ $f->phone }}</p></div>
                    @unless($f->is_read)
                        <form method="POST" action="{{ route('tenant.feedback.read', [$tenant, $f->id]) }}">@csrf
                            <button class="btn-ghost min-h-[44px] text-sm">Mark read</button></form>
                    @endunless
                </div>
                @if($f->message)<p class="mt-2 text-slate-600">{{ $f->message }}</p>@endif
            </div>
        @empty
            <div class="card p-10 text-center text-slate-500">No feedback yet — link share karo!</div>
        @endforelse
        {{ $feedbacks->links() }}
    </div>
</div>
@endsection
