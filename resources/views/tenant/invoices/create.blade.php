@extends('layouts.tenant')
@section('title', 'New Invoice')
@section('heading', 'New Invoice')
@section('content')

@php
    $productOptions = $products->map(fn ($p) => ['name' => $p->name, 'price' => (float) $p->price, 'tax' => (float) $p->tax_percent])->values();
@endphp

<form method="POST" action="{{ route('tenant.invoices.store', $tenant) }}"
      x-data="invoiceForm()" class="grid lg:grid-cols-3 gap-5 items-start">
    @csrf
    <div class="card p-5 lg:col-span-2">
        <h3 class="section-title">Items</h3>
        <div class="space-y-3 mt-4">
            <template x-for="(item, i) in items" :key="i">
                <div class="grid grid-cols-12 gap-2 items-end">
                    <div class="col-span-12 sm:col-span-5">
                        <label class="label" x-show="i === 0">Item</label>
                        <input :name="`items[${i}][name]`" x-model="item.name" list="product-list" required class="input" placeholder="Item name">
                    </div>
                    <div class="col-span-3 sm:col-span-2"><label class="label" x-show="i === 0">Qty</label>
                        <input :name="`items[${i}][qty]`" x-model.number="item.qty" type="number" min="1" class="input"></div>
                    <div class="col-span-4 sm:col-span-2"><label class="label" x-show="i === 0">Price ₹</label>
                        <input :name="`items[${i}][price]`" x-model.number="item.price" type="number" step="0.01" min="0" class="input"></div>
                    <div class="col-span-3 sm:col-span-2"><label class="label" x-show="i === 0">GST %</label>
                        <input :name="`items[${i}][tax_percent]`" x-model.number="item.tax" type="number" step="0.01" min="0" max="28" class="input"></div>
                    <button type="button" @click="items.splice(i,1)" class="col-span-2 grid min-h-[44px] place-items-center text-xl font-semibold text-rose-600 sm:col-span-1" aria-label="Remove item">&times;</button>
                </div>
            </template>
        </div>
        <datalist id="product-list">
            @foreach($products as $p)<option value="{{ $p->name }}"></option>@endforeach
        </datalist>
        <button type="button" @click="items.push({name:'',qty:1,price:0,tax:5})" class="btn-secondary mt-4 min-h-[44px] text-sm">@include('partials.icon', ['name' => 'plus', 'class' => 'h-4 w-4']) Add item</button>

        <div class="grid sm:grid-cols-2 gap-3 mt-6">
            <div><label class="label">Customer</label>
                <select name="customer_id" class="input" @change="pickCustomer($event)">
                    <option value="">Walk-in / new</option>
                    @foreach($customers as $c)<option value="{{ $c->id }}" data-name="{{ $c->name }}" data-phone="{{ $c->phone }}">{{ $c->name }} · {{ $c->phone }}</option>@endforeach
                </select></div>
            <div><label class="label">Customer name</label><input name="customer_name" x-model="customerName" class="input"></div>
            <div><label class="label">Phone</label><input name="customer_phone" x-model="customerPhone" class="input"></div>
            <div><label class="label">Customer GSTIN</label><input name="customer_gst" class="input" placeholder="optional"></div>
        </div>
    </div>

    <div class="card p-5 lg:sticky lg:top-24">
        <h3 class="section-title">Summary</h3>
        <dl class="mt-4 space-y-2.5 text-sm">
            <div class="flex justify-between"><dt class="text-slate-500">Subtotal</dt><dd class="font-bold" x-text="'₹' + subtotal.toLocaleString('en-IN')"></dd></div>
            <div class="flex justify-between"><dt class="text-slate-500">GST</dt><dd class="font-bold" x-text="'₹' + tax.toLocaleString('en-IN')"></dd></div>
            <div class="flex justify-between items-center"><dt class="text-slate-500">Discount ₹</dt>
                <dd><input name="discount" x-model.number="discount" type="number" step="0.01" min="0" class="input !w-28 !py-1.5 text-right"></dd></div>
            <div class="flex justify-between border-t pt-3 text-lg"><dt class="font-bold">Total</dt>
                <dd class="font-bold text-indigo-600" x-text="'₹' + total.toLocaleString('en-IN')"></dd></div>
        </dl>
        <label class="label mt-4">Paid now ₹</label>
        <input name="paid_amount" type="number" step="0.01" min="0" class="input" placeholder="0 = full due">
        <label class="label mt-3">Due date</label>
        <input name="due_date" type="date" class="input">
        <label class="label mt-3">Notes</label>
        <input name="notes" class="input" placeholder="optional">
        <button class="btn-primary mt-5 min-h-[44px] w-full">Create Invoice</button>
    </div>
</form>
@endsection
@push('scripts')<script>
const invoiceProducts = @json($productOptions);
function invoiceForm() {
    const products = invoiceProducts;
    return {
        items: [{ name: '', qty: 1, price: 0, tax: 5 }],
        discount: 0, customerName: '', customerPhone: '',
        init() {
            this.$watch('items', () => this.items.forEach(i => {
                const p = products.find(p => p.name === i.name);
                if (p && !i.price) { i.price = p.price; i.tax = p.tax; }
            }), { deep: true });
        },
        pickCustomer(e) {
            const o = e.target.selectedOptions[0];
            this.customerName = o?.dataset.name || '';
            this.customerPhone = o?.dataset.phone || '';
        },
        get subtotal() { return this.items.reduce((s, i) => s + i.qty * i.price, 0); },
        get tax() { return this.items.reduce((s, i) => s + i.qty * i.price * i.tax / 100, 0); },
        get total() { return Math.max(0, this.subtotal + this.tax - (this.discount || 0)); },
    };
}
</script>@endpush
