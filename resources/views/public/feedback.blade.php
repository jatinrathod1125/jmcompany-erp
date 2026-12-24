<!DOCTYPE html>
<html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Feedback — {{ $tenant->name }}</title>
<link rel="icon" href="{{ asset('images/logo.webp') }}">
@vite(['resources/css/app.css'])
<script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
</head>
<body class="font-sans bg-slate-100 text-slate-800 min-h-screen grid place-items-center p-4"
      style="background:radial-gradient(700px 400px at 50% -10%, rgba(6,182,212,.35), transparent), #f1f5f9">
<div class="w-full max-w-md">
    <div class="text-center mb-5">
        <img src="{{ asset('images/logo.webp') }}" class="h-16 w-16 rounded-2xl object-cover mx-auto shadow-lg">
        <h1 class="text-2xl font-extrabold mt-3">{{ $tenant->name }}</h1>
        <p class="text-slate-500 text-sm">{{ $tenant->city }} · Tamaro experience kevo rahyo?</p>
    </div>

    @if(!empty($thanks))
        <div class="card p-8 text-center">
            <p class="text-6xl">🙏</p>
            <h2 class="text-xl font-extrabold mt-3">Thank you!</h2>
            <p class="text-slate-500 mt-1">Tamaro feedback mali gayo. Fari mulakat thase!</p>
            <a href="{{ route('public.menu', $tenant) }}" class="btn-primary mt-5">Menu juo</a>
        </div>
    @else
        <form method="POST" action="{{ route('public.feedback', $tenant) }}" class="card p-6" x-data="{ rating: 5 }">
            @csrf
            <p class="label text-center">Rating apo</p>
            <div class="flex justify-center gap-1 text-5xl">
                @for($i = 1; $i <= 5; $i++)
                    <button type="button" @click="rating = {{ $i }}"
                            :class="rating >= {{ $i }} ? 'text-amber-400' : 'text-slate-300'"
                            class="transition hover:scale-110">★</button>
                @endfor
            </div>
            <input type="hidden" name="rating" x-model="rating">
            <label class="label mt-5">Name</label>
            <input name="name" class="input" placeholder="Tamaru name">
            <label class="label mt-3">Phone</label>
            <input name="phone" class="input" placeholder="98XXXXXXXX">
            <label class="label mt-3">Message</label>
            <textarea name="message" rows="3" class="input" placeholder="Su gamiyu? Su sudharvu joye?"></textarea>
            <button class="btn-primary w-full mt-5 !py-3">Send Feedback ⭐</button>
        </form>
    @endif
    <p class="text-center text-xs text-slate-400 mt-4">Powered by JM Company ERP</p>
</div>
</body></html>
