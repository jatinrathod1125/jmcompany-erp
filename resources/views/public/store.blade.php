<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $tenant->name }} — Order Online</title>
    <link rel="icon" href="{{ asset('images/logo.webp') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
</head>
<body class="font-sans bg-slate-50 text-slate-800 antialiased" x-data="store()">
    <header class="text-white px-5 pt-10 pb-8 text-center rounded-b-[2rem] shadow-lg"
            style="background: radial-gradient(420px 200px at 85% 0%, rgba(6,182,212,.55), transparent 60%), linear-gradient(120deg,#312e81,#1d4ed8 60%,#0e7490)">
        @if($tenant->logo)
            <img src="{{ asset('storage/' . $tenant->logo) }}" class="h-16 w-16 rounded-2xl object-cover mx-auto ring-2 ring-white/30">
        @endif
        <h1 class="text-3xl font-extrabold mt-3">{{ $tenant->name }}</h1>
        <p class="text-cyan-200 text-sm mt-1 capitalize">{{ $tenant->business_type }} · {{ $tenant->city }}</p>
        @if($tenant->address)<p class="text-sm mt-1 opacity-90">📍 {{ $tenant->address }}</p>@endif
        <p class="mt-3 inline-block bg-white/15 rounded-full px-4 py-1.5 text-sm font-semibold">
            🛍️ Order online — pay on pickup / delivery</p>
    </header>

    <main class="max-w-3xl mx-auto px-4 py-6 pb-32">
        <input x-model="search" type="text" placeholder="🔍 Search items..."
               class="w-full bg-white border border-slate-200 rounded-2xl px-5 py-3 shadow-sm outline-none focus:ring-2 focus:ring-indigo-400">

        <nav class="flex gap-2 overflow-x-auto py-4 -mx-1 px-1">
            @foreach($categories as $category)
                <a href="#cat-{{ $category->id }}"
                   class="shrink-0 rounded-full bg-white border border-indigo-100 px-4 py-2 text-sm font-bold text-indigo-700 shadow-sm">
                    {{ $category->icon }} {{ $category->name }}</a>
            @endforeach
        </nav>

        @if($featured->isNotEmpty())
            <section>
                <h2 class="text-xl font-extrabold">⭐ Popular right now</h2>
                <div class="mt-3 grid sm:grid-cols-2 gap-3">
                    @foreach($featured as $product)
                        @include('public._store-item', ['product' => $product])
                    @endforeach
                </div>
            </section>
        @endif

        @foreach($categories as $category)
            <section id="cat-{{ $category->id }}" class="mt-8">
                <h2 class="text-xl font-extrabold">{{ $category->icon }} {{ $category->name }}</h2>
                <div class="mt-3 grid sm:grid-cols-2 gap-3">
                    @foreach($category->products as $product)
                        @include('public._store-item', ['product' => $product])
                    @endforeach
                </div>
            </section>
        @endforeach

        <p class="text-center text-xs text-slate-400 mt-10">
            Powered by <b>JM Company ERP</b> · Prices include all taxes where applicable</p>
    </main>

    {{-- sticky cart bar --}}
    <div x-show="count > 0" x-cloak
         class="fixed bottom-0 inset-x-0 z-30 bg-white/95 backdrop-blur border-t border-slate-200 shadow-2xl">
        <div class="max-w-3xl mx-auto px-4 py-3">
            <div x-show="open" class="max-h-56 overflow-y-auto pb-3 space-y-2">
                <template x-for="item in cart" :key="item.id">
                    <div class="flex items-center gap-3 text-sm">
                        <span class="flex-1 font-semibold truncate" x-text="item.name"></span>
                        <span class="flex items-center gap-2">
                            <button @click="change(item, -1)" class="h-7 w-7 rounded-full bg-slate-100 font-bold">−</button>
                            <b x-text="item.qty"></b>
                            <button @click="change(item, 1)" class="h-7 w-7 rounded-full bg-slate-100 font-bold">+</button>
                        </span>
                        <b class="w-16 text-right" x-text="'₹' + (item.price * item.qty).toLocaleString('en-IN')"></b>
                    </div>
                </template>
                <input x-model="customerName" placeholder="Your name"
                       class="w-full border border-slate-200 rounded-xl px-4 py-2 text-sm mt-2">
                <input x-model="customerAddress" placeholder="Delivery address (optional)"
                       class="w-full border border-slate-200 rounded-xl px-4 py-2 text-sm">
            </div>
            <div class="flex items-center gap-3">
                <button @click="open = !open" class="font-bold text-sm">
                    🛒 <span x-text="count"></span> items · ₹<span x-text="total.toLocaleString('en-IN')"></span>
                    <span x-text="open ? '▾' : '▴'"></span>
                </button>
                <button @click="orderOnWhatsApp()"
                        class="ml-auto bg-emerald-500 hover:bg-emerald-600 text-white font-bold rounded-xl px-5 py-2.5">
                    Order on WhatsApp →</button>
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
            add(id, name, price) {
                const found = this.cart.find(i => i.id === id);
                if (found) found.qty++;
                else this.cart.push({ id, name, price, qty: 1 });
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
