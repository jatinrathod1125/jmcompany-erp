@extends('layouts.tenant')
@section('title', 'Feedback')
@section('heading', '⭐ Customer Feedback')
@section('content')

<div class="grid lg:grid-cols-3 gap-5 items-start">
    <div class="card p-6 text-center">
        <p class="text-6xl font-extrabold brand-text">{{ $avg }}</p>
        <p class="text-2xl mt-1">{{ str_repeat('★', round($avg)) }}<span class="text-slate-300">{{ str_repeat('★', 5 - round($avg)) }}</span></p>
        <p class="text-sm text-slate-500 mt-1">{{ $total }} reviews</p>
        <div class="mt-5 text-left">
            <label class="label">Public feedback link (QR / counter par muko)</label>
            <div class="flex gap-2">
                <input id="feedback-link" readonly value="{{ $publicUrl }}" class="input text-sm">
                <button class="btn-ghost shrink-0" onclick="navigator.clipboard.writeText(document.getElementById('feedback-link').value);this.textContent='Copied!'">Copy</button>
            </div>
            <img class="mx-auto mt-4 rounded-2xl border border-slate-100" width="180" height="180" alt="Feedback QR"
                 src="https://api.qrserver.com/v1/create-qr-code/?size=180x180&data={{ urlencode($publicUrl) }}">
        </div>
    </div>

    <div class="lg:col-span-2 space-y-3">
        @forelse($feedbacks as $f)
            <div class="card p-5 {{ $f->is_read ? '' : 'ring-2 ring-indigo-200' }}">
                <div class="flex items-start justify-between gap-3">
                    <div><p class="font-extrabold">{{ $f->name ?? 'Guest' }}
                        <span class="text-amber-500 ml-1">{{ str_repeat('★', $f->rating) }}</span></p>
                        <p class="text-xs text-slate-400">{{ $f->created_at->diffForHumans() }} · {{ $f->phone }}</p></div>
                    @unless($f->is_read)
                        <form method="POST" action="{{ route('tenant.feedback.read', [$tenant, $f->id]) }}">@csrf
                            <button class="text-xs font-bold text-indigo-600 hover:underline">Mark read</button></form>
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
