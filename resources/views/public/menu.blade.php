<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $tenant->name }} — Menu</title>
    <link rel="icon" href="{{ asset('images/logo-mark.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @include('partials.tenant-theme')
</head>
<body class="tenant-themed bg-slate-50 font-sans text-slate-800 antialiased">

    {{-- cover hero --}}
    <header class="relative">
        <img fetchpriority="high" decoding="async" src="{{ \App\Support\ProductImages::cover($tenant->business_type) }}" alt="{{ $tenant->name }}"
             class="h-56 w-full object-cover sm:h-64">
        <div class="absolute inset-0 bg-gradient-to-t from-slate-950/80 via-slate-950/35 to-slate-950/10"></div>
        <div class="absolute inset-x-0 bottom-0">
            <div class="mx-auto flex max-w-3xl items-end gap-4 px-4 pb-6 sm:px-6">
                @if($tenant->logo)
                    <img loading="lazy" decoding="async" src="{{ $tenant->logo_url }}" alt="{{ $tenant->name }}"
                         class="hidden h-16 w-16 shrink-0 rounded-xl object-cover ring-2 ring-white/60 sm:block">
                @endif
                <div class="min-w-0 text-white">
                    <h1 class="truncate text-2xl font-bold tracking-tight sm:text-3xl">{{ $tenant->name }}</h1>
                    <p class="mt-1 text-sm capitalize text-slate-200">{{ $tenant->business_type }}@if($tenant->city) · {{ $tenant->city }}@endif</p>
                    <div class="mt-2.5 flex flex-wrap items-center gap-x-4 gap-y-1.5 text-[13px] text-slate-100">
                        @if($tenant->address)
                            <span class="inline-flex items-center gap-1.5">
                                @include('partials.icon', ['name' => 'pin', 'class' => 'h-4 w-4 shrink-0']) {{ $tenant->address }}
                            </span>
                        @endif
                        @if($tenant->phone)
                            <a href="tel:{{ $tenant->phone }}" class="inline-flex items-center gap-1.5 hover:text-white">
                                @include('partials.icon', ['name' => 'phone', 'class' => 'h-4 w-4 shrink-0']) {{ $tenant->phone }}
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </header>

    {{-- sticky category chips --}}
    <div class="sticky top-0 z-20 border-b border-slate-200 bg-white/95 backdrop-blur">
        <nav class="no-scrollbar mx-auto flex max-w-3xl gap-2 overflow-x-auto px-4 py-3 sm:px-6">
            @foreach($categories as $category)
                <a href="#cat-{{ $category->id }}"
                   class="shrink-0 rounded-full bg-white px-3.5 py-1.5 text-[13px] font-semibold text-slate-600 ring-1 ring-inset ring-slate-300 transition hover:bg-indigo-50 hover:text-indigo-700 hover:ring-indigo-200">
                    {{ $category->name }}
                </a>
            @endforeach
            @if($combos->isNotEmpty())
                <a href="#combos"
                   class="shrink-0 rounded-full bg-white px-3.5 py-1.5 text-[13px] font-semibold text-slate-600 ring-1 ring-inset ring-slate-300 transition hover:bg-indigo-50 hover:text-indigo-700 hover:ring-indigo-200">
                    Combos
                </a>
            @endif
        </nav>
    </div>

    <main class="mx-auto max-w-3xl px-4 pb-10 pt-6 sm:px-6">
        @foreach($categories as $category)
            <section id="cat-{{ $category->id }}" class="mt-8 scroll-mt-20 first:mt-0">
                <div class="flex items-baseline gap-2.5">
                    <h2 class="text-lg font-bold tracking-tight text-slate-900">{{ $category->name }}</h2>
                    <span class="text-[13px] text-slate-400">{{ $category->products->count() }} items</span>
                </div>
                <div class="card mt-3.5 divide-y divide-slate-100 overflow-hidden">
                    @foreach($category->products as $product)
                        <article class="flex gap-4 p-4">
                            <img loading="lazy" decoding="async" src="{{ $product->image_url }}" alt="{{ $product->name }}"
                                 class="h-24 w-24 shrink-0 rounded-xl bg-slate-100 object-cover sm:h-28 sm:w-28">
                            <div class="min-w-0 flex-1">
                                <div class="flex items-start gap-2">
                                    <span class="mt-0.5 grid h-4 w-4 shrink-0 place-items-center rounded-[4px] border-2 {{ $product->food_type === 'veg' ? 'border-emerald-600' : 'border-rose-600' }}"
                                          title="{{ $product->food_type === 'veg' ? 'Veg' : 'Non-veg' }}">
                                        <span class="h-1.5 w-1.5 rounded-full {{ $product->food_type === 'veg' ? 'bg-emerald-600' : 'bg-rose-600' }}"></span>
                                    </span>
                                    <h3 class="flex-1 font-semibold leading-snug text-slate-900">
                                        {{ $product->name }}
                                        @if($product->is_featured)
                                            <span class="badge-amber ml-1 align-middle">
                                                @include('partials.icon', ['name' => 'star', 'class' => 'h-3 w-3']) Popular
                                            </span>
                                        @endif
                                    </h3>
                                    <p class="whitespace-nowrap font-bold text-slate-900">₹{{ number_format($product->price) }}</p>
                                </div>
                                @if($product->description)
                                    <p class="mt-1.5 line-clamp-2 text-[13px] leading-relaxed text-slate-500">{{ $product->description }}</p>
                                @endif
                                @if($product->variants->isNotEmpty())
                                    <p class="mt-2 flex flex-wrap gap-1.5">
                                        @foreach($product->variants as $variant)
                                            <span class="badge-slate">{{ $variant->name }} · ₹{{ number_format($variant->price) }}</span>
                                        @endforeach
                                    </p>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>
        @endforeach

        @if($combos->isNotEmpty())
            <section id="combos" class="mt-9 scroll-mt-20">
                <h2 class="flex items-center gap-2 text-lg font-bold tracking-tight text-slate-900">
                    <span class="text-indigo-600">@include('partials.icon', ['name' => 'gift', 'class' => 'h-5 w-5'])</span> Combos
                </h2>
                <div class="mt-3.5 space-y-3">
                    @foreach($combos as $combo)
                        <article class="card flex items-start gap-4 p-4">
                            <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-indigo-50 text-indigo-600">
                                @include('partials.icon', ['name' => 'gift', 'class' => 'h-5 w-5'])
                            </span>
                            <div class="min-w-0 flex-1">
                                <div class="flex items-start justify-between gap-3">
                                    <h3 class="font-semibold leading-snug text-slate-900">{{ $combo->name }}</h3>
                                    <p class="whitespace-nowrap font-bold text-slate-900">₹{{ number_format($combo->price) }}
                                        <span class="text-[13px] font-medium text-slate-400 line-through">₹{{ number_format($combo->mrp) }}</span></p>
                                </div>
                                <p class="mt-1 text-[13px] leading-relaxed text-slate-500">{{ $combo->items->map(fn($i) => $i->qty . '× ' . $i->product?->name)->join(', ') }}</p>
                                <span class="badge-green mt-2">Save ₹{{ number_format(max(0, $combo->mrp - $combo->price)) }}</span>
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif

        @if($categories->isEmpty() && $combos->isEmpty())
            <div class="card mt-8 p-10 text-center">
                <p class="font-semibold text-slate-900">Menu coming soon</p>
                <p class="mt-1 text-sm text-slate-500">{{ $tenant->name }} has not added any items yet. Please check back shortly.</p>
            </div>
        @endif

        <footer class="pt-10 text-center text-xs text-slate-400">
            Prices include applicable taxes · Powered by <span class="font-semibold text-slate-500">JM Company</span>
        </footer>
    </main>
</body>
</html>
