@extends('layouts.tenant')
@section('title', 'Billing Counter')
@section('heading', 'Billing Counter')
@section('content')

<div x-data="pos()" class="grid items-start gap-5 pb-20 xl:grid-cols-3 xl:pb-0">
    {{-- ===== left: product picker ===== --}}
    <div class="min-w-0 xl:col-span-2">
        <div class="relative">
            <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-slate-400">
                @include('partials.icon', ['name' => 'search', 'class' => 'h-[18px] w-[18px]'])
            </span>
            <input x-model="search" type="search" class="input !py-2.5 !pl-10" placeholder="Search product by name...">
        </div>

        <div class="no-scrollbar -mx-1 mt-3 flex gap-2 overflow-x-auto px-1 pb-1">
            <button @click="category = ''" class="shrink-0 rounded-full px-3.5 py-1.5 text-[13px] font-semibold ring-1 ring-inset transition"
                    :class="category === '' ? 'bg-indigo-600 text-white ring-indigo-600' : 'bg-white text-slate-600 ring-slate-300 hover:bg-slate-50 hover:text-slate-900'">All items</button>
            @foreach($categories as $cat)
                <button @click="category = @js($cat->name)" class="shrink-0 rounded-full px-3.5 py-1.5 text-[13px] font-semibold ring-1 ring-inset transition"
                        :class="category === @js($cat->name) ? 'bg-indigo-600 text-white ring-indigo-600' : 'bg-white text-slate-600 ring-slate-300 hover:bg-slate-50 hover:text-slate-900'">
                    {{ $cat->name }}
                </button>
            @endforeach
        </div>

        <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
            <template x-for="p in filtered" :key="p.id">
                <button @click="add(p)" class="card group overflow-hidden text-left transition hover:border-indigo-300 hover:shadow-md focus:outline-none focus:ring-2 focus:ring-indigo-500 active:scale-[.99]">
                    <span class="relative block">
                        <img :src="p.image" :alt="p.name" loading="lazy" class="aspect-[4/3] w-full bg-slate-100 object-cover">
                        <span class="absolute left-2 top-2 grid h-4 w-4 place-items-center rounded-[4px] border-2 bg-white"
                              :class="p.food_type === 'veg' ? 'border-emerald-600' : 'border-rose-600'"
                              :title="p.food_type === 'veg' ? 'Veg' : 'Non-veg'">
                            <span class="h-1.5 w-1.5 rounded-full" :class="p.food_type === 'veg' ? 'bg-emerald-600' : 'bg-rose-600'"></span>
                        </span>
                        <span x-show="p.stock !== null" class="badge-slate absolute right-2 top-2 !bg-white/95"
                              x-text="'Stock ' + p.stock + (p.unit ? ' ' + p.unit : '')"></span>
                    </span>
                    <span class="block p-3">
                        <span class="line-clamp-2 min-h-[2.5em] text-sm font-semibold leading-snug text-slate-900" x-text="p.name"></span>
                        <span class="mt-0.5 block truncate text-xs text-slate-400" x-text="p.category || 'No category'"></span>
                        <span class="mt-2 flex items-center justify-between">
                            <span class="text-[15px] font-bold text-slate-900" x-text="'₹' + p.price.toLocaleString('en-IN')"></span>
                            <span class="grid h-7 w-7 place-items-center rounded-lg bg-indigo-50 text-indigo-600 transition group-hover:bg-indigo-600 group-hover:text-white">
                                @include('partials.icon', ['name' => 'plus', 'class' => 'h-4 w-4'])
                            </span>
                        </span>
                        <span x-show="p.variants.length" class="mt-1 block text-[11px] font-medium text-indigo-600">Sizes available</span>
                    </span>
                </button>
            </template>
            <div x-show="!filtered.length" class="card col-span-full p-10 text-center">
                <span class="mx-auto grid h-11 w-11 place-items-center rounded-full bg-slate-100 text-slate-400">
                    @include('partials.icon', ['name' => 'cube', 'class' => 'h-5 w-5'])
                </span>
                <p class="mt-3 text-sm font-semibold text-slate-900">No products found</p>
                <p class="mt-1 text-sm text-slate-500">Try a different search, or import your menu.</p>
                <a href="{{ route('tenant.menu-import', $tenant) }}" class="btn-secondary mt-4 !py-2">
                    @include('partials.icon', ['name' => 'sparkles', 'class' => 'h-4 w-4']) Import menu with AI
                </a>
            </div>
        </div>

        @if($combos->isNotEmpty())
            <h3 class="section-title mt-7 flex items-center gap-2">
                <span class="text-indigo-600">@include('partials.icon', ['name' => 'gift', 'class' => 'h-5 w-5'])</span> Combos
            </h3>
            <div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                @foreach($combos as $combo)
                    <button @click="addCombo({{ $combo->id }}, @js($combo->name), {{ $combo->price }})"
                            class="card group p-4 text-left transition hover:border-indigo-300 hover:shadow-md active:scale-[.99]">
                        <span class="flex items-start gap-3">
                            <span class="grid h-10 w-10 shrink-0 place-items-center rounded-lg bg-indigo-50 text-indigo-600">
                                @include('partials.icon', ['name' => 'gift', 'class' => 'h-5 w-5'])
                            </span>
                            <span class="min-w-0">
                                <span class="block truncate text-sm font-semibold text-slate-900">{{ $combo->name }}</span>
                                <span class="mt-0.5 block text-xs leading-relaxed text-slate-500">{{ $combo->items->map(fn($i) => $i->qty . '× ' . $i->product?->name)->join(', ') }}</span>
                            </span>
                        </span>
                        <span class="mt-3 flex items-baseline gap-2">
                            <span class="text-[15px] font-bold text-slate-900">₹{{ number_format($combo->price) }}</span>
                            <span class="text-xs text-slate-400 line-through">₹{{ number_format($combo->mrp) }}</span>
                            <span class="badge-green ml-auto">Save ₹{{ number_format(max(0, $combo->mrp - $combo->price)) }}</span>
                        </span>
                    </button>
                @endforeach
            </div>
        @endif

        @if($heldOrders->isNotEmpty())
            <h3 class="section-title mt-7 flex items-center gap-2">
                <span class="text-amber-600">@include('partials.icon', ['name' => 'clock', 'class' => 'h-5 w-5'])</span> Held bills
            </h3>
            <div class="mt-3 flex flex-wrap gap-2">
                @foreach($heldOrders as $held)
                    <span class="inline-flex items-center gap-2 rounded-full bg-amber-50 px-3.5 py-1.5 text-[13px] font-medium text-amber-800 ring-1 ring-inset ring-amber-600/25">
                        {{ $held->order_no }} · ₹{{ number_format($held->total) }} · {{ $held->items->count() }} items
                        @if(\Illuminate\Support\Facades\Route::has('tenant.pos.resume'))
                        <form method="POST" action="{{ route('tenant.pos.resume', [$tenant, $held]) }}">
                            @csrf
                            <button class="font-semibold text-emerald-700 hover:text-emerald-800" title="Resume held bill">Resume</button>
                        </form>
                        @elseif(auth()->user()?->hasPermission('kitchen.update'))
                        <form method="POST" action="{{ route('tenant.kitchen.status', [$tenant, $held]) }}">
                            @csrf
                            <input type="hidden" name="status" value="pending">
                            <button class="font-semibold text-emerald-700 hover:text-emerald-800" title="Resume held bill">Resume</button>
                        </form>
                        @endif
                        <form method="POST" action="{{ route('tenant.orders.held.destroy', [$tenant, $held]) }}"
                              onsubmit="return confirm('Remove held bill?')">
                            @csrf @method('DELETE')
                            <button class="font-bold leading-none text-rose-500 hover:text-rose-700" title="Remove held bill" aria-label="Remove held bill">&times;</button>
                        </form>
                    </span>
                @endforeach
            </div>
        @endif
    </div>

    {{-- ===== right: cart ===== --}}
    <div id="pos-cart" class="card scroll-mt-24 overflow-hidden xl:sticky xl:top-24">
        <div class="flex items-center gap-2 border-b border-slate-100 px-5 py-4">
            <span class="text-indigo-600">@include('partials.icon', ['name' => 'cart', 'class' => 'h-5 w-5'])</span>
            <h3 class="section-title">Current order</h3>
            <span x-show="cart.length" class="badge-indigo ml-auto" x-text="cart.reduce((s, l) => s + l.qty, 0) + ' items'"></span>
        </div>

        <div class="p-5 pt-4">
            {{-- order type segmented: dine-in / takeaway / delivery --}}
            <div class="grid grid-cols-3 gap-1 rounded-lg bg-slate-100 p-1 text-[13px] font-semibold">
                @foreach(['dine_in' => 'Dine-in', 'takeaway' => 'Takeaway', 'delivery' => 'Delivery'] as $value => $label)
                    <button @click="type = '{{ $value }}'" class="rounded-md py-1.5 transition"
                            :class="type === '{{ $value }}' ? 'bg-white text-slate-900 shadow-sm ring-1 ring-slate-200' : 'text-slate-500 hover:text-slate-800'">{{ $label }}</button>
                @endforeach
            </div>

            <select x-show="type === 'dine_in'" x-model="tableId" class="input mt-3">
                <option value="">Select table (optional)</option>
                @foreach($tables as $table)
                    <option value="{{ $table->id }}">{{ $table->name }} · {{ $table->capacity }} seats · {{ $table->status }}</option>
                @endforeach
            </select>

            <div class="mt-3 grid grid-cols-2 gap-2">
                <input x-model="customerName" class="input" placeholder="Customer name">
                <input x-model="customerPhone" type="tel" class="input" placeholder="Phone">
            </div>
            <input x-show="type === 'delivery'" x-model="address" class="input mt-2" placeholder="Delivery address">

            {{-- cart lines --}}
            <div class="mt-4 max-h-[38vh] space-y-2 overflow-y-auto pr-1">
                <template x-for="(line, i) in cart" :key="i">
                    <div class="rounded-xl border border-slate-200 bg-white p-3">
                        <div class="flex items-start gap-3">
                            <img x-show="line.image" :src="line.image" :alt="line.name" loading="lazy"
                                 class="h-11 w-11 shrink-0 rounded-lg bg-slate-100 object-cover">
                            <span x-show="!line.image" class="grid h-11 w-11 shrink-0 place-items-center rounded-lg bg-indigo-50 text-indigo-600">
                                @include('partials.icon', ['name' => 'gift', 'class' => 'h-5 w-5'])
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-semibold leading-snug text-slate-900">
                                    <span x-text="line.name"></span>
                                    <span x-show="line.variant_name" class="text-xs font-medium text-indigo-600" x-text="'(' + line.variant_name + ')'"></span>
                                </p>
                                <p class="mt-0.5 text-xs text-slate-400" x-text="'₹' + line.price + ' each'"></p>
                            </div>
                            <p class="whitespace-nowrap text-sm font-bold text-slate-900" x-text="'₹' + lineTotal(line)"></p>
                        </div>
                        <div class="mt-2.5 flex items-center gap-2">
                            <span class="inline-flex items-center rounded-lg ring-1 ring-inset ring-slate-300">
                                <button @click="line.qty = Math.max(1, line.qty - 1)" class="grid h-8 w-8 place-items-center rounded-l-lg text-slate-600 hover:bg-slate-50" aria-label="Decrease quantity">−</button>
                                <span class="w-8 text-center text-sm font-bold text-slate-900" x-text="line.qty"></span>
                                <button @click="line.qty++" class="grid h-8 w-8 place-items-center rounded-r-lg text-slate-600 hover:bg-slate-50" aria-label="Increase quantity">+</button>
                            </span>
                            <button @click="cart.splice(i, 1)" class="ml-auto text-[13px] font-semibold text-rose-600 hover:text-rose-700">Remove</button>
                        </div>
                        {{-- add-ons for this line --}}
                        <div class="mt-2.5 flex flex-wrap gap-1.5" x-show="addons.length">
                            <template x-for="a in addons" :key="a.id">
                                <button @click="toggleAddon(line, a)"
                                        class="rounded-full px-2.5 py-1 text-[11px] font-semibold ring-1 ring-inset transition"
                                        :class="line.addons.some(x => x.name === a.name) ? 'bg-indigo-600 text-white ring-indigo-600' : 'bg-white text-slate-500 ring-slate-300 hover:text-slate-800'"
                                        x-text="'+ ' + a.name + ' ₹' + a.price"></button>
                            </template>
                        </div>
                    </div>
                </template>
                <div x-show="!cart.length" class="rounded-xl border border-dashed border-slate-200 px-4 py-8 text-center">
                    <span class="mx-auto grid h-10 w-10 place-items-center rounded-full bg-slate-100 text-slate-400">
                        @include('partials.icon', ['name' => 'cart', 'class' => 'h-5 w-5'])
                    </span>
                    <p class="mt-2.5 text-sm font-semibold text-slate-700">Cart is empty</p>
                    <p class="mt-0.5 text-[13px] text-slate-400">Tap a product to start billing.</p>
                </div>
            </div>

            {{-- coupon + discount --}}
            <div class="mt-4 flex gap-2">
                <div class="relative flex-1">
                    <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-slate-400">
                        @include('partials.icon', ['name' => 'tag', 'class' => 'h-4 w-4'])
                    </span>
                    <input x-model="couponCode" class="input !pl-9 uppercase" placeholder="Coupon code">
                </div>
                <button @click="applyCoupon()" class="btn-secondary shrink-0">Apply</button>
            </div>
            <p x-show="couponMsg" class="mt-1.5 text-xs font-semibold" :class="couponOk ? 'text-emerald-600' : 'text-rose-500'" x-text="couponMsg"></p>
            <div class="mt-2 flex items-center gap-2">
                <input x-model.number="loyaltyPoints" type="number" min="0" step="1" class="input" placeholder="Loyalty points to redeem (customer phone needed)">
            </div>
            <p class="mt-1 text-xs text-slate-400">1 point = ₹{{ $loyalty['point_value'] ?? 1 }} · server caps points at the customer's balance.</p>

            <div class="mt-4 space-y-1.5 border-t border-dashed border-slate-200 pt-4 text-sm">
                <p class="flex justify-between"><span class="text-slate-500">Subtotal</span><span class="font-semibold text-slate-900" x-text="'₹' + subtotal.toFixed(2)"></span></p>
                <p class="flex justify-between text-emerald-600" x-show="discount > 0"><span>Discount</span><span class="font-semibold" x-text="'−₹' + discount.toFixed(2)"></span></p>
                <p class="flex justify-between"><span class="text-slate-500">GST tax</span><span class="font-semibold text-slate-900" x-text="'₹' + tax.toFixed(2)"></span></p>
                <p class="flex items-baseline justify-between border-t border-slate-100 pt-2.5">
                    <span class="font-semibold text-slate-900">Total</span>
                    <span class="text-xl font-bold tracking-tight text-slate-900" x-text="'₹' + total.toFixed(2)"></span>
                </p>
            </div>

            {{-- payment methods --}}
            <p class="label mt-4">Payment method</p>
            <div class="grid grid-cols-4 gap-1 rounded-lg bg-slate-100 p-1 text-[13px] font-semibold">
                @foreach(['cash' => 'Cash', 'upi' => 'UPI', 'card' => 'Card', 'split' => 'Split'] as $value => $label)
                    <button @click="payment = '{{ $value }}'" class="rounded-md py-1.5 transition"
                            :class="payment === '{{ $value }}' ? 'bg-white text-slate-900 shadow-sm ring-1 ring-slate-200' : 'text-slate-500 hover:text-slate-800'">{{ $label }}</button>
                @endforeach
            </div>

            {{-- split bill between people --}}
            <div x-show="payment === 'split'" class="mt-3 rounded-xl bg-indigo-50 p-3 ring-1 ring-inset ring-indigo-600/10">
                <div class="flex flex-wrap items-center gap-2 text-sm font-semibold text-slate-800">
                    Split between
                    <span class="inline-flex items-center rounded-lg bg-white ring-1 ring-inset ring-slate-300">
                        <button @click="splitCount = Math.max(2, splitCount - 1)" class="grid h-7 w-7 place-items-center rounded-l-lg hover:bg-slate-50" aria-label="Fewer people">−</button>
                        <span class="w-7 text-center" x-text="splitCount"></span>
                        <button @click="splitCount++" class="grid h-7 w-7 place-items-center rounded-r-lg hover:bg-slate-50" aria-label="More people">+</button>
                    </span>
                    people · <span class="text-indigo-700" x-text="'₹' + (total / splitCount).toFixed(2) + ' each'"></span>
                </div>
            </div>

            <div class="mt-4 grid grid-cols-3 gap-2">
                <button @click="submit('held')" :disabled="!cart.length || busy" class="btn-secondary !px-2 disabled:opacity-40">
                    @include('partials.icon', ['name' => 'clock', 'class' => 'h-4 w-4']) Hold
                </button>
                <button @click="submit('pending')" :disabled="!cart.length || busy" class="btn-primary col-span-2 !py-2.5 disabled:opacity-40">
                    <span x-show="!busy" class="inline-flex items-center gap-2">
                        @include('partials.icon', ['name' => 'check', 'class' => 'h-[18px] w-[18px]']) Place order &amp; print KOT
                    </span>
                    <span x-show="busy">Saving...</span>
                </button>
            </div>
            <a href="{{ route('tenant.orders', $tenant) }}" class="mt-3 flex items-center justify-center gap-1 text-sm font-semibold text-indigo-600 hover:text-indigo-700">
                View all orders @include('partials.icon', ['name' => 'arrow', 'class' => 'h-4 w-4'])
            </a>
        </div>
    </div>

    {{-- mobile sticky cart bar --}}
    <a href="#pos-cart" x-show="cart.length" x-cloak
       class="fixed inset-x-4 bottom-4 z-30 flex items-center gap-3 rounded-xl bg-slate-900 px-4 py-3 text-white shadow-xl xl:hidden">
        @include('partials.icon', ['name' => 'cart', 'class' => 'h-5 w-5'])
        <span class="text-sm font-semibold" x-text="cart.reduce((s, l) => s + l.qty, 0) + ' items'"></span>
        <span class="ml-auto text-sm font-bold" x-text="'₹' + total.toFixed(2)"></span>
        <span class="inline-flex items-center gap-1 text-sm font-semibold text-indigo-300">Checkout
            @include('partials.icon', ['name' => 'arrow', 'class' => 'h-4 w-4'])</span>
    </a>
</div>
@endsection

@push('scripts')
@php
    $posProducts = $products->map(fn($p) => [
        'id' => $p->id, 'name' => $p->name, 'price' => (float) $p->price,
        'image' => $p->image_url,
        'stock' => $p->stock_qty !== null ? (float) $p->stock_qty : null, 'unit' => $p->unit,
        'category' => $p->category?->name ?? '', 'food_type' => $p->food_type,
        'tax_percent' => (float) $p->tax_percent,
        'variants' => $p->variants->map(fn($v) => ['id' => $v->id, 'name' => $v->name, 'price' => (float) $v->price])->values(),
    ])->values();
    $posAddons = $addons->map(fn($a) => ['id' => $a->id, 'name' => $a->name, 'price' => (float) $a->price])->values();
    $posCoupons = $coupons->map(fn($c) => [
        'code' => $c->code, 'type' => $c->type, 'value' => (float) $c->value,
        'min_order' => (float) $c->min_order, 'max_discount' => $c->max_discount ? (float) $c->max_discount : null,
    ])->values();
@endphp
<script>
    function pos() {
        return {
            products: @json($posProducts),
            addons: @json($posAddons),
            coupons: @json($posCoupons),
            search: '', category: '', cart: [], busy: false,
            type: 'dine_in', tableId: '', customerName: '', customerPhone: '', address: '',
            couponCode: '', couponMsg: '', couponOk: false, appliedCoupon: null, loyaltyPoints: 0,
            pointValue: {{ (float) ($loyalty['point_value'] ?? 1) }},
            payment: 'cash', splitCount: 2,

            get filtered() {
                return this.products.filter(p =>
                    (!this.category || p.category === this.category) &&
                    p.name.toLowerCase().includes(this.search.toLowerCase()));
            },
            add(p) {
                if (p.variants.length) {
                    // ask size with a small SweetAlert picker
                    const options = { '': 'Regular ₹' + p.price };
                    p.variants.forEach(v => options[v.name] = v.name + ' ₹' + v.price);
                    Swal.fire({ title: p.name, input: 'select', inputOptions: options,
                        confirmButtonText: 'Add to cart', confirmButtonColor: '#4f46e5' })
                    .then(r => {
                        if (!r.isConfirmed) return;
                        const v = p.variants.find(v => v.name === r.value);
                        this.pushLine(p, v ? v.name : null, v ? v.price : p.price, v ? v.id : null);
                    });
                } else {
                    this.pushLine(p, null, p.price, null);
                }
            },
            addCombo(id, name, price) {
                this.cart.push({ product_id: null, combo_id: id, name, variant_name: null, variant_id: null, image: null,
                    price, qty: 1, tax_percent: {{ $tenant->tax_percent }}, addons: [] });
            },
            pushLine(p, variant, price, variantId) {
                const found = this.cart.find(l => l.product_id === p.id && l.variant_name === variant && !l.addons.length);
                if (found) { found.qty++; return; }
                this.cart.push({ product_id: p.id, combo_id: null, name: p.name, variant_name: variant, variant_id: variantId, image: p.image,
                    price, qty: 1, tax_percent: p.tax_percent, addons: [] });
            },
            toggleAddon(line, addon) {
                const i = line.addons.findIndex(a => a.name === addon.name);
                i >= 0 ? line.addons.splice(i, 1) : line.addons.push({ id: addon.id, name: addon.name, price: addon.price });
            },
            lineTotal(line) {
                return ((line.price + line.addons.reduce((s, a) => s + a.price, 0)) * line.qty).toFixed(2);
            },
            get subtotal() { return this.cart.reduce((s, l) => s + parseFloat(this.lineTotal(l)), 0); },
            get tax() {
                // GST is charged after discount, allocated by line value
                const factor = this.subtotal > 0 ? (this.subtotal - this.discount) / this.subtotal : 0;
                return this.cart.reduce((s, l) =>
                    s + parseFloat(this.lineTotal(l)) * factor * l.tax_percent / 100, 0);
            },
            get discount() {
                let d = 0;
                const c = this.appliedCoupon;
                if (c && this.subtotal >= c.min_order) {
                    d = c.type === 'percent' ? this.subtotal * Math.min(c.value, 100) / 100 : c.value;
                    if (c.max_discount) d = Math.min(d, c.max_discount);
                }
                d += Math.max(0, this.loyaltyPoints || 0) * this.pointValue;
                return Math.min(d, this.subtotal);
            },
            get total() { return this.subtotal - this.discount + this.tax; },
            applyCoupon() {
                const c = this.coupons.find(c => c.code === this.couponCode.trim().toUpperCase());
                if (!c) { this.appliedCoupon = null; this.couponOk = false; this.couponMsg = 'Coupon not found.'; return; }
                if (this.subtotal < c.min_order) {
                    this.appliedCoupon = null; this.couponOk = false;
                    this.couponMsg = 'Needs minimum order ₹' + c.min_order; return;
                }
                this.appliedCoupon = c; this.couponOk = true;
                this.couponMsg = 'Coupon applied.';
            },
            submit(status) {
                this.busy = true;
                const payload = {
                    type: this.type, status,
                    dining_table_id: this.type === 'dine_in' && this.tableId ? this.tableId : null,
                    customer_name: this.customerName || null,
                    customer_phone: this.customerPhone || null,
                    delivery_address: this.type === 'delivery' ? this.address : null,
                    coupon_code: this.appliedCoupon ? this.appliedCoupon.code : null,
                    loyalty_points: Math.max(0, this.loyaltyPoints || 0),
                    payment_method: this.payment,
                    paid_amount: this.total,
                    split_payments: this.payment === 'split'
                        ? Array.from({ length: this.splitCount }, (_, i) => {
                            const each = Math.round(this.total / this.splitCount * 100) / 100;
                            return {
                                name: 'Person ' + (i + 1),
                                // last person takes the rounding remainder
                                amount: i === this.splitCount - 1
                                    ? Math.round((this.total - each * (this.splitCount - 1)) * 100) / 100
                                    : each,
                                method: 'upi',
                            };
                          })
                        : null,
                    items: this.cart.map(({ image, ...line }) => line),
                };

                $.ajax({
                    url: '{{ route('tenant.pos.store', $tenant) }}', method: 'POST',
                    data: JSON.stringify(payload), contentType: 'application/json',
                    headers: { 'X-CSRF-TOKEN': $('meta[name=csrf-token]').attr('content') },
                }).done(res => {
                    this.busy = false;
                    if (status === 'held') {
                        Swal.fire({ icon: 'info', title: 'Bill held', text: res.order_no + ' saved. Reloading...', timer: 1500, showConfirmButton: false })
                            .then(() => location.reload());
                        return;
                    }
                    Swal.fire({
                        icon: 'success', title: 'Order ' + res.order_no + ' placed!',
                        html: 'Total <b>₹' + res.total + '</b> · ' + res.kot_no + ' sent to kitchen',
                        showCancelButton: true, confirmButtonText: 'Print KOT', cancelButtonText: 'New bill',
                        confirmButtonColor: '#4f46e5',
                    }).then(r => {
                        if (r.isConfirmed) window.open(res.kot_url, '_blank');
                        location.reload();
                    });
                }).fail(xhr => {
                    this.busy = false;
                    Swal.fire({ icon: 'error', title: 'Could not save order',
                        text: xhr.responseJSON?.message || 'Please check the cart and try again.' });
                });
            },
        };
    }
</script>
@endpush
