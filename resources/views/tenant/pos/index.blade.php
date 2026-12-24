@extends('layouts.tenant')
@section('title', 'Billing Counter')
@section('heading', '🧾 Billing Counter')
@section('content')

<div x-data="pos()" class="grid xl:grid-cols-3 gap-5 items-start">
    {{-- ===== left: product picker ===== --}}
    <div class="xl:col-span-2">
        <div class="flex flex-col sm:flex-row gap-3">
            <input x-model="search" class="input flex-1" placeholder="🔍 Search product...">
            <div class="flex gap-2 overflow-x-auto pb-1">
                <button @click="category = ''" class="shrink-0 rounded-full px-4 py-2 text-sm font-bold border"
                        :class="category === '' ? 'brand-gradient text-white border-transparent' : 'bg-white border-slate-200'">All</button>
                @foreach($categories as $cat)
                    <button @click="category = '{{ $cat->name }}'" class="shrink-0 rounded-full px-4 py-2 text-sm font-bold border"
                            :class="category === '{{ $cat->name }}' ? 'brand-gradient text-white border-transparent' : 'bg-white border-slate-200'">
                        {{ $cat->icon }} {{ $cat->name }}
                    </button>
                @endforeach
            </div>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-3 mt-4">
            <template x-for="p in filtered" :key="p.id">
                <button @click="add(p)" class="card p-4 text-left hover:ring-2 hover:ring-indigo-300 transition active:scale-[.98]">
                    <span class="inline-block h-3.5 w-3.5 rounded border-2" :class="p.food_type === 'veg' ? 'border-emerald-600 bg-emerald-600/20' : 'border-rose-600 bg-rose-600/20'"></span>
                    <span class="block font-bold text-sm leading-snug mt-1.5" x-text="p.name"></span>
                    <span class="block text-xs text-slate-400 mt-0.5" x-text="p.category"></span>
                    <span class="block font-extrabold text-indigo-600 mt-2" x-text="'₹' + p.price"></span>
                    <span x-show="p.variants.length" class="block text-[11px] text-cyan-600 font-semibold mt-0.5">sizes available</span>
                </button>
            </template>
            <p x-show="!filtered.length" class="col-span-full card p-8 text-center text-slate-500">
                No products. <a href="{{ route('tenant.menu-import', $tenant) }}" class="text-indigo-600 font-bold">Import menu with AI ✨</a>
            </p>
        </div>

        @if($combos->isNotEmpty())
            <h3 class="font-extrabold mt-6 mb-3">🎁 Combos</h3>
            <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                @foreach($combos as $combo)
                    <button @click="addCombo({{ $combo->id }}, @js($combo->name), {{ $combo->price }})"
                            class="rounded-2xl p-4 text-left text-white brand-gradient shadow-md active:scale-[.98] transition">
                        <span class="block font-extrabold text-sm">{{ $combo->name }}</span>
                        <span class="block text-xs text-white/80 mt-0.5">{{ $combo->items->map(fn($i) => $i->qty . '× ' . $i->product?->name)->join(', ') }}</span>
                        <span class="block font-extrabold mt-2">₹{{ number_format($combo->price) }}
                            <span class="line-through text-white/60 text-xs">₹{{ number_format($combo->mrp) }}</span></span>
                    </button>
                @endforeach
            </div>
        @endif

        @if($heldOrders->isNotEmpty())
            <h3 class="font-extrabold mt-6 mb-3">⏸️ Held bills</h3>
            <div class="flex flex-wrap gap-2">
                @foreach($heldOrders as $held)
                    <span class="inline-flex items-center gap-2 rounded-full bg-amber-50 border border-amber-200 px-4 py-2 text-sm font-semibold">
                        {{ $held->order_no }} · ₹{{ number_format($held->total) }} · {{ $held->items->count() }} items
                        <form method="POST" action="{{ route('tenant.orders.held.destroy', [$tenant, $held]) }}"
                              onsubmit="return confirm('Remove held bill?')">
                            @csrf @method('DELETE')
                            <button class="text-rose-500 font-bold">×</button>
                        </form>
                    </span>
                @endforeach
            </div>
        @endif
    </div>

    {{-- ===== right: cart ===== --}}
    <div class="card p-5 xl:sticky xl:top-24">
        {{-- order type tabs: 17 dine-in, 21 takeaway, 22 delivery --}}
        <div class="grid grid-cols-3 gap-1 rounded-2xl bg-slate-100 p-1 text-sm font-bold">
            @foreach(['dine_in' => '🍽️ Dine-in', 'takeaway' => '🛍️ Takeaway', 'delivery' => '🛵 Delivery'] as $value => $label)
                <button @click="type = '{{ $value }}'" class="rounded-xl py-2 transition"
                        :class="type === '{{ $value }}' ? 'brand-gradient text-white shadow' : 'text-slate-500'">{{ $label }}</button>
            @endforeach
        </div>

        <select x-show="type === 'dine_in'" x-model="tableId" class="input mt-3">
            <option value="">Select table (optional)</option>
            @foreach($tables as $table)
                <option value="{{ $table->id }}">{{ $table->name }} · {{ $table->capacity }} seats · {{ $table->status }}</option>
            @endforeach
        </select>

        <div class="grid grid-cols-2 gap-2 mt-3">
            <input x-model="customerName" class="input !py-2" placeholder="Customer name">
            <input x-model="customerPhone" class="input !py-2" placeholder="Phone">
        </div>
        <input x-show="type === 'delivery'" x-model="address" class="input !py-2 mt-2" placeholder="Delivery address">

        {{-- cart lines --}}
        <div class="mt-4 space-y-3 max-h-[38vh] overflow-y-auto pr-1">
            <template x-for="(line, i) in cart" :key="i">
                <div class="rounded-2xl bg-slate-50 border border-slate-100 p-3">
                    <div class="flex items-start gap-2">
                        <p class="flex-1 font-bold text-sm leading-snug">
                            <span x-text="line.name"></span>
                            <span x-show="line.variant_name" class="text-cyan-600 text-xs" x-text="'(' + line.variant_name + ')'"></span>
                        </p>
                        <p class="font-extrabold text-indigo-600 whitespace-nowrap" x-text="'₹' + lineTotal(line)"></p>
                    </div>
                    <div class="flex items-center gap-2 mt-2">
                        <button @click="line.qty = Math.max(1, line.qty - 1)" class="h-8 w-8 rounded-lg bg-white border font-extrabold">−</button>
                        <span class="w-8 text-center font-extrabold" x-text="line.qty"></span>
                        <button @click="line.qty++" class="h-8 w-8 rounded-lg bg-white border font-extrabold">+</button>
                        <span class="text-xs text-slate-400" x-text="'₹' + line.price + ' each'"></span>
                        <button @click="cart.splice(i, 1)" class="ml-auto text-rose-500 font-bold text-sm">Remove</button>
                    </div>
                    {{-- add-ons for this line --}}
                    <div class="flex flex-wrap gap-1.5 mt-2" x-show="addons.length">
                        <template x-for="a in addons" :key="a.id">
                            <button @click="toggleAddon(line, a)"
                                    class="rounded-full px-2.5 py-1 text-[11px] font-bold border transition"
                                    :class="line.addons.some(x => x.name === a.name) ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-white border-slate-200 text-slate-500'"
                                    x-text="'+ ' + a.name + ' ₹' + a.price"></button>
                        </template>
                    </div>
                </div>
            </template>
            <p x-show="!cart.length" class="text-center text-slate-400 py-8">Cart is empty.<br>Tap a product to start billing.</p>
        </div>

        {{-- coupon + discount (24) --}}
        <div class="flex gap-2 mt-4">
            <input x-model="couponCode" class="input !py-2 uppercase" placeholder="Coupon code">
            <button @click="applyCoupon()" class="btn-ghost !py-2 shrink-0">Apply</button>
        </div>
        <p x-show="couponMsg" class="text-xs font-semibold mt-1.5" :class="couponOk ? 'text-emerald-600' : 'text-rose-500'" x-text="couponMsg"></p>

        <div class="mt-4 space-y-1.5 text-sm border-t border-dashed border-slate-200 pt-4">
            <p class="flex justify-between"><span class="text-slate-500">Subtotal</span><b x-text="'₹' + subtotal.toFixed(2)"></b></p>
            <p class="flex justify-between text-emerald-600" x-show="discount > 0"><span>Discount</span><b x-text="'−₹' + discount.toFixed(2)"></b></p>
            <p class="flex justify-between"><span class="text-slate-500">GST tax</span><b x-text="'₹' + tax.toFixed(2)"></b></p>
            <p class="flex justify-between text-xl font-extrabold pt-1"><span>Total</span><span class="brand-text" x-text="'₹' + total.toFixed(2)"></span></p>
        </div>

        {{-- payment (25) --}}
        <div class="grid grid-cols-4 gap-1 rounded-2xl bg-slate-100 p-1 text-sm font-bold mt-4">
            @foreach(['cash' => '💵 Cash', 'upi' => '📱 UPI', 'card' => '💳 Card', 'split' => '✂️ Split'] as $value => $label)
                <button @click="payment = '{{ $value }}'" class="rounded-xl py-2 transition"
                        :class="payment === '{{ $value }}' ? 'brand-gradient text-white shadow' : 'text-slate-500'">{{ $label }}</button>
            @endforeach
        </div>

        {{-- 23: split bill between people --}}
        <div x-show="payment === 'split'" class="mt-3 rounded-2xl bg-indigo-50 p-3">
            <div class="flex items-center gap-2 text-sm font-bold">
                Split between
                <button @click="splitCount = Math.max(2, splitCount - 1)" class="h-7 w-7 rounded-lg bg-white border font-extrabold">−</button>
                <span x-text="splitCount"></span>
                <button @click="splitCount++" class="h-7 w-7 rounded-lg bg-white border font-extrabold">+</button>
                people · <span class="text-indigo-700" x-text="'₹' + (total / splitCount).toFixed(2) + ' each'"></span>
            </div>
        </div>

        <div class="grid grid-cols-3 gap-2 mt-4">
            <button @click="submit('held')" :disabled="!cart.length || busy" class="btn-ghost !px-2 disabled:opacity-40">⏸️ Hold</button>
            <button @click="submit('pending')" :disabled="!cart.length || busy" class="btn-primary col-span-2 !py-3 text-base disabled:opacity-40">
                <span x-show="!busy">✅ Place Order & Print KOT</span>
                <span x-show="busy">Saving...</span>
            </button>
        </div>
        <a href="{{ route('tenant.orders', $tenant) }}" class="block text-center text-sm font-bold text-indigo-600 mt-3">View all orders →</a>
    </div>
</div>
@endsection

@push('scripts')
@php
    $posProducts = $products->map(fn($p) => [
        'id' => $p->id, 'name' => $p->name, 'price' => (float) $p->price,
        'category' => $p->category?->name ?? '', 'food_type' => $p->food_type,
        'tax_percent' => (float) $p->tax_percent,
        'variants' => $p->variants->map(fn($v) => ['name' => $v->name, 'price' => (float) $v->price])->values(),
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
            couponCode: '', couponMsg: '', couponOk: false, appliedCoupon: null,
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
                        this.pushLine(p, v ? v.name : null, v ? v.price : p.price);
                    });
                } else {
                    this.pushLine(p, null, p.price);
                }
            },
            addCombo(id, name, price) {
                this.cart.push({ product_id: null, name: '🎁 ' + name, variant_name: null,
                    price, qty: 1, tax_percent: {{ $tenant->tax_percent }}, addons: [] });
            },
            pushLine(p, variant, price) {
                const found = this.cart.find(l => l.product_id === p.id && l.variant_name === variant && !l.addons.length);
                if (found) { found.qty++; return; }
                this.cart.push({ product_id: p.id, name: p.name, variant_name: variant,
                    price, qty: 1, tax_percent: p.tax_percent, addons: [] });
            },
            toggleAddon(line, addon) {
                const i = line.addons.findIndex(a => a.name === addon.name);
                i >= 0 ? line.addons.splice(i, 1) : line.addons.push({ name: addon.name, price: addon.price });
            },
            lineTotal(line) {
                return ((line.price + line.addons.reduce((s, a) => s + a.price, 0)) * line.qty).toFixed(2);
            },
            get subtotal() { return this.cart.reduce((s, l) => s + parseFloat(this.lineTotal(l)), 0); },
            get tax() {
                return this.cart.reduce((s, l) =>
                    s + parseFloat(this.lineTotal(l)) * l.tax_percent / 100, 0);
            },
            get discount() {
                if (!this.appliedCoupon) return 0;
                const c = this.appliedCoupon;
                if (this.subtotal < c.min_order) return 0;
                let d = c.type === 'percent' ? this.subtotal * c.value / 100 : c.value;
                if (c.max_discount) d = Math.min(d, c.max_discount);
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
                this.couponMsg = 'Coupon applied 🎉';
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
                    payment_method: this.payment,
                    paid_amount: this.total,
                    split_payments: this.payment === 'split'
                        ? Array.from({ length: this.splitCount }, (_, i) => ({
                            name: 'Person ' + (i + 1),
                            amount: Math.round(this.total / this.splitCount * 100) / 100,
                            method: 'upi',
                          }))
                        : null,
                    items: this.cart,
                };

                $.ajax({
                    url: '{{ route('tenant.pos.store', $tenant) }}', method: 'POST',
                    data: JSON.stringify(payload), contentType: 'application/json',
                    headers: { 'X-CSRF-TOKEN': $('meta[name=csrf-token]').attr('content') },
                }).done(res => {
                    this.busy = false;
                    if (status === 'held') {
                        Swal.fire({ icon: 'info', title: 'Bill held ⏸️', text: res.order_no + ' saved. Reloading...', timer: 1500, showConfirmButton: false })
                            .then(() => location.reload());
                        return;
                    }
                    Swal.fire({
                        icon: 'success', title: 'Order ' + res.order_no + ' placed!',
                        html: 'Total <b>₹' + res.total + '</b> · ' + res.kot_no + ' sent to kitchen',
                        showCancelButton: true, confirmButtonText: '🖨️ Print KOT', cancelButtonText: 'New bill',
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
