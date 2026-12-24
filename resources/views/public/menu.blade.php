<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $tenant->name }} — Menu</title>
    <link rel="icon" href="{{ asset('images/logo.webp') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans bg-slate-50 text-slate-800 antialiased">
    <header class="text-white px-5 pt-10 pb-8 text-center rounded-b-[2rem] shadow-lg"
            style="background: radial-gradient(420px 200px at 85% 0%, rgba(6,182,212,.55), transparent 60%), linear-gradient(120deg,#312e81,#1d4ed8 60%,#0e7490)">
        @if($tenant->logo)
            <img src="{{ asset('storage/' . $tenant->logo) }}" class="h-16 w-16 rounded-2xl object-cover mx-auto ring-2 ring-white/30">
        @endif
        <h1 class="text-3xl font-extrabold mt-3">{{ $tenant->name }}</h1>
        <p class="text-cyan-200 text-sm mt-1 capitalize">{{ $tenant->business_type }} · {{ $tenant->city }}</p>
        @if($tenant->phone)<p class="text-sm mt-1">📞 {{ $tenant->phone }}</p>@endif
    </header>

    <main class="max-w-2xl mx-auto px-4 py-6">
        {{-- category chips --}}
        <nav class="flex gap-2 overflow-x-auto pb-2 -mx-1 px-1">
            @foreach($categories as $category)
                <a href="#cat-{{ $category->id }}" class="shrink-0 rounded-full bg-white border border-indigo-100 px-4 py-2 text-sm font-bold text-indigo-700 shadow-sm">
                    {{ $category->icon }} {{ $category->name }}
                </a>
            @endforeach
        </nav>

        @foreach($categories as $category)
            <section id="cat-{{ $category->id }}" class="mt-7">
                <h2 class="text-xl font-extrabold flex items-center gap-2">{{ $category->icon }} {{ $category->name }}</h2>
                <div class="mt-3 space-y-3">
                    @foreach($category->products as $product)
                        <article class="bg-white rounded-2xl border border-slate-100 shadow-sm p-4 flex gap-4">
                            @if($product->image)
                                <img src="{{ $product->image_url }}" class="h-20 w-20 rounded-xl object-cover shrink-0">
                            @endif
                            <div class="flex-1 min-w-0">
                                <div class="flex items-start gap-2">
                                    <span class="mt-1 h-4 w-4 shrink-0 rounded border-2 grid place-items-center {{ $product->food_type === 'veg' ? 'border-emerald-600' : 'border-rose-600' }}">
                                        <span class="h-2 w-2 rounded-full {{ $product->food_type === 'veg' ? 'bg-emerald-600' : 'bg-rose-600' }}"></span>
                                    </span>
                                    <h3 class="font-bold flex-1">{{ $product->name }}
                                        @if($product->is_featured)<span class="text-xs bg-amber-100 text-amber-700 rounded-full px-2 py-0.5 font-bold">★ Popular</span>@endif
                                    </h3>
                                    <p class="font-extrabold text-indigo-600 whitespace-nowrap">₹{{ number_format($product->price) }}</p>
                                </div>
                                @if($product->description)<p class="text-sm text-slate-500 mt-1">{{ $product->description }}</p>@endif
                                @if($product->variants->isNotEmpty())
                                    <p class="text-xs text-slate-500 mt-1.5">{{ $product->variants->map(fn($v) => $v->name . ' ₹' . number_format($v->price))->join(' · ') }}</p>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>
        @endforeach

        @if($combos->isNotEmpty())
            <section class="mt-8">
                <h2 class="text-xl font-extrabold">🎁 Combos</h2>
                <div class="mt-3 space-y-3">
                    @foreach($combos as $combo)
                        <article class="rounded-2xl p-4 text-white shadow-md brand-gradient">
                            <div class="flex justify-between gap-3">
                                <h3 class="font-extrabold">{{ $combo->name }}</h3>
                                <p class="font-extrabold whitespace-nowrap">₹{{ number_format($combo->price) }}
                                    <span class="line-through text-white/60 text-sm">₹{{ number_format($combo->mrp) }}</span></p>
                            </div>
                            <p class="text-sm text-white/85 mt-1">{{ $combo->items->map(fn($i) => $i->qty . '× ' . $i->product?->name)->join(', ') }}</p>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif

        <footer class="text-center text-xs text-slate-400 py-8">
            Prices include applicable taxes · Powered by <b class="brand-text">JM Company</b>
        </footer>
    </main>
</body>
</html>
