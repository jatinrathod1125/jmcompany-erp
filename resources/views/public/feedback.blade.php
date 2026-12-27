<!DOCTYPE html>
<html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Feedback — {{ $tenant->name }}</title>
<link rel="icon" href="{{ asset('images/logo-mark.png') }}">
@vite(['resources/css/app.css'])
@include('partials.tenant-theme')
<script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
</head>
<body class="tenant-themed font-sans bg-slate-50 text-slate-900 min-h-screen grid place-items-center p-4">
<div class="w-full max-w-md">
    <div class="text-center mb-5">
        <img src="{{ asset('images/logo-mark.png') }}" class="h-14 w-14 rounded-xl object-contain bg-white p-0.5 mx-auto ring-1 ring-slate-200" alt="">
        <h1 class="page-title !text-2xl mt-3">{{ $tenant->name }}</h1>
        <p class="text-slate-500 text-sm">{{ $tenant->city }} · Tamaro experience kevo rahyo?</p>
    </div>

    @if(!empty($thanks))
        <div class="card p-8 text-center">
            <span class="mx-auto grid h-11 w-11 place-items-center rounded-full bg-emerald-50 text-emerald-600">@include('partials.icon', ['name' => 'check', 'class' => 'h-6 w-6'])</span>
            <h2 class="section-title !text-lg mt-3">Thank you!</h2>
            <p class="text-slate-500 mt-1">Tamaro feedback mali gayo. Fari mulakat thase!</p>
            <a href="{{ route('public.menu', $tenant) }}" class="btn-primary mt-5 min-h-[44px]">Menu juo</a>
        </div>
    @else
        <form method="POST" action="{{ route('public.feedback', $tenant) }}" class="card p-6" x-data="{ rating: 5 }">
            @csrf
            <p class="label text-center">Rating apo</p>
            <div class="flex justify-center gap-1">
                @for($i = 1; $i <= 5; $i++)
                    <button type="button" @click="rating = {{ $i }}"
                            :class="rating >= {{ $i }} ? 'text-amber-500' : 'text-slate-300'"
                            class="grid min-h-[44px] min-w-[44px] place-items-center transition hover:text-amber-500" aria-label="Rate {{ $i }}">@include('partials.icon', ['name' => 'star', 'class' => 'h-9 w-9'])</button>
                @endfor
            </div>
            <input type="hidden" name="rating" x-model="rating">
            <label class="label mt-5">Name</label>
            <input name="name" class="input min-h-[44px]" placeholder="Tamaru name">
            <label class="label mt-3">Phone</label>
            <input name="phone" class="input min-h-[44px]" placeholder="98XXXXXXXX">
            <label class="label mt-3">Message</label>
            <textarea name="message" rows="3" class="input min-h-[44px]" placeholder="Su gamiyu? Su sudharvu joye?"></textarea>
            <button class="btn-primary w-full mt-5 !py-3 min-h-[44px]">@include('partials.icon', ['name' => 'star', 'class' => 'h-4 w-4']) Send Feedback</button>
        </form>
    @endif
    <p class="text-center text-xs text-slate-500 mt-4">Powered by JM Company ERP</p>
</div>
</body></html>
