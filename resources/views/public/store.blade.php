<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $tenant->name }} — Order Online</title>
    <link rel="icon" href="{{ asset('images/logo-mark.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @include('partials.tenant-theme')
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
</head>
<body class="tenant-themed bg-slate-50 font-sans text-slate-800 antialiased" x-data="store()">

    {{-- cover hero --}}
    <header class="relative">
        <img fetchpriority="high" decoding="async" src="{{ \App\Support\ProductImages::cover($tenant->business_type) }}" alt="{{ $tenant->name }}"
             class="h-60 w-full object-cover sm:h-72">
        <div class="absolute inset-0 bg-gradient-to-t from-slate-950/80 via-slate-950/35 to-slate-950/10"></div>
        <div class="absolute inset-x-0 bottom-0">
            <div class="mx-auto flex max-w-5xl items-end gap-4 px-4 pb-6 sm:px-6">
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
                        <span class="badge-green !bg-emerald-500/20 !text-emerald-100 !ring-emerald-300/30">
                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-300"></span> Order online · pay on pickup / delivery
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </header>

    {{-- sticky search + category chips --}}
    <div class="sticky top-0 z-20 border-b border-slate-200 bg-white/95 backdrop-blur">
        <div class="mx-auto max-w-5xl px-4 py-3 sm:px-6">
            <div class="relative">
                <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-slate-400">
                    @include('partials.icon', ['name' => 'search', 'class' => 'h-[18px] w-[18px]'])
                </span>
                <input x-model="search" type="search" placeholder="Search items..."
                       class="input !py-2.5 !pl-10">
            </div>
            <nav class="no-scrollbar -mx-1 mt-2.5 flex gap-2 overflow-x-auto px-1 pb-0.5">
                @foreach($categories as $category)
                    <a href="#cat-{{ $category->id }}"
                       class="shrink-0 rounded-full bg-white px-3.5 py-1.5 text-[13px] font-semibold text-slate-600 ring-1 ring-inset ring-slate-300 transition hover:bg-indigo-50 hover:text-indigo-700 hover:ring-indigo-200">
                        {{ $category->name }}</a>
                @endforeach
            </nav>
        </div>
    </div>

    <main class="mx-auto max-w-5xl px-4 pb-36 pt-6 sm:px-6">
        @if($featured->isNotEmpty())
            <section>
                <h2 class="flex items-center gap-2 text-lg font-bold tracking-tight text-slate-900">
                    <span class="text-amber-500">@include('partials.icon', ['name' => 'star', 'class' => 'h-5 w-5'])</span>
                    Popular right now
                </h2>
                <div class="mt-3.5 grid grid-cols-1 gap-3.5 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach($featured as $product)
                        @include('public._store-item', ['product' => $product])
                    @endforeach
                </div>
            </section>
        @endif

        @foreach($categories as $category)
            <section id="cat-{{ $category->id }}" class="mt-9 scroll-mt-36">
                <div class="flex items-baseline gap-2.5">
                    <h2 class="text-lg font-bold tracking-tight text-slate-900">{{ $category->name }}</h2>
                    <span class="text-[13px] text-slate-400">{{ $category->products->count() }} items</span>
                </div>
                <div class="mt-3.5 grid grid-cols-1 gap-3.5 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach($category->products as $product)
                        @include('public._store-item', ['product' => $product])
                    @endforeach
                </div>
            </section>
        @endforeach

        @if($categories->isEmpty() && $featured->isEmpty())
            <div class="card mt-9 p-10 text-center">
                <p class="font-semibold text-slate-900">Menu coming soon</p>
                <p class="mt-1 text-sm text-slate-500">{{ $tenant->name }} has not added any items yet. Please check back shortly.</p>
            </div>
        @endif

        <p class="mt-12 text-center text-xs text-slate-400">
            Powered by <span class="font-semibold text-slate-500">JM Company ERP</span> · Prices include all taxes where applicable
        </p>
    </main>

    {{-- sticky cart bar + drawer --}}
    <div x-show="count > 0" x-cloak
         class="fixed inset-x-0 bottom-0 z-30 border-t border-slate-200 bg-white/95 shadow-[0_-8px_30px_rgba(15,23,42,.12)] backdrop-blur">
        <div class="mx-auto max-w-5xl px-4 py-3 sm:px-6">
            <div x-show="open" x-cloak class="max-h-[55vh] overflow-y-auto pb-3">
                <p class="flex items-center gap-2 pb-2 text-sm font-bold text-slate-900">
                    <span class="text-indigo-600">@include('partials.icon', ['name' => 'cart', 'class' => 'h-[18px] w-[18px]'])</span>
                    Your order
                </p>
                <div class="divide-y divide-slate-100">
                    <template x-for="item in cart" :key="item.id">
                        <div class="flex items-center gap-3 py-2.5 text-sm">
                            <img decoding="async" x-show="item.image" :src="item.image" :alt="item.name" loading="lazy"
                                 class="h-10 w-10 shrink-0 rounded-lg bg-slate-100 object-cover">
                            <span class="min-w-0 flex-1">
                                <span class="block truncate font-semibold text-slate-900" x-text="item.name"></span>
                                <span class="text-xs text-slate-400" x-text="'₹' + item.price.toLocaleString('en-IN') + ' each'"></span>
                            </span>
                            <span class="inline-flex items-center rounded-lg ring-1 ring-inset ring-slate-300">
                                <button @click="change(item, -1)" class="grid h-7 w-7 place-items-center rounded-l-lg text-slate-600 hover:bg-slate-50" aria-label="Remove one">−</button>
                                <b class="w-7 text-center text-slate-900" x-text="item.qty"></b>
                                <button @click="change(item, 1)" class="grid h-7 w-7 place-items-center rounded-r-lg text-slate-600 hover:bg-slate-50" aria-label="Add one">+</button>
                            </span>
                            <b class="w-16 text-right text-slate-900" x-text="'₹' + (item.price * item.qty).toLocaleString('en-IN')"></b>
                        </div>
                    </template>
                </div>
                <div class="mt-2 grid gap-2 sm:grid-cols-2">
                    <input x-model="customerName" placeholder="Your name" class="input">
                    <input x-model="customerAddress" placeholder="Delivery address (optional)" class="input">
                </div>
            </div>
            <div class="flex items-center gap-3">
                <button @click="open = !open" class="flex items-center gap-2 text-left">
                    <span class="relative grid h-10 w-10 place-items-center rounded-lg bg-indigo-50 text-indigo-600">
                        @include('partials.icon', ['name' => 'cart', 'class' => 'h-5 w-5'])
                        <span class="absolute -right-1.5 -top-1.5 grid h-5 min-w-[20px] place-items-center rounded-full bg-indigo-600 px-1 text-[11px] font-bold text-white" x-text="count"></span>
                    </span>
                    <span>
                        <span class="block text-[13px] font-semibold leading-tight text-slate-900">
                            <span x-text="count"></span> items · ₹<span x-text="total.toLocaleString('en-IN')"></span>
                        </span>
                        <span class="block text-xs leading-tight text-slate-400" x-text="open ? 'Hide order details' : 'View order details'"></span>
                    </span>
                    <span class="text-slate-400 transition" :class="open ? 'rotate-180' : ''">
                        @include('partials.icon', ['name' => 'chevron', 'class' => 'h-4 w-4'])
                    </span>
                </button>
                <button @click="orderOnWhatsApp()"
                        class="ml-auto inline-flex items-center gap-2 rounded-lg bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-700 sm:px-5">
                    @include('partials.icon', ['name' => 'phone', 'class' => 'h-4 w-4'])
                    Order on WhatsApp
                    @include('partials.icon', ['name' => 'arrow', 'class' => 'h-4 w-4'])
                </button>
            </div>
        </div>
    </div>

<script>
    function store() {
        return {
            search: '', cart: [], open: false, customerName: '', customerAddress: '',
            get count() { return this.cart.reduce((s, i) => s + i.qty, 0); },
            get total() { return this.cart.reduce((s, i) => s + i.qty * i.price, 0); },
            qtyOf(id) { const i = this.cart.find(i => i.id === id); return i ? i.qty : 0; },
            add(id, name, price, image = null) {
                const found = this.cart.find(i => i.id === id);
                if (found) found.qty++;
                else this.cart.push({ id, name, price, image, qty: 1 });
            },
            dec(id) {
                const item = this.cart.find(i => i.id === id);
                if (item) this.change(item, -1);
            },
            change(item, delta) {
                item.qty += delta;
                if (item.qty <= 0) this.cart = this.cart.filter(i => i.id !== item.id);
            },
            orderOnWhatsApp() {
                let msg = 'Hello {{ $tenant->name }}! I want to order:\n';
                this.cart.forEach(i => msg += `• ${i.name} x${i.qty} = ₹${i.price * i.qty}\n`);
                msg += `Total: ₹${this.total}\n`;
                if (this.customerName) msg += `Name: ${this.customerName}\n`;
                if (this.customerAddress) msg += `Address: ${this.customerAddress}`;
                window.open('https://wa.me/{{ $whatsapp }}?text=' + encodeURIComponent(msg), '_blank');
            }
        };
    }
</script>
</body>
</html>
