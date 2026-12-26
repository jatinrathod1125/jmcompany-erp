@extends('layouts.tenant')
@section('title', $product ? 'Edit Product' : 'Add Product')
@section('heading', $product ? 'Edit Product' : 'Add Product')
@section('content')

{{-- header --}}
<div class="flex flex-wrap items-end justify-between gap-3">
    <div>
        <a href="{{ route('tenant.products.index', $tenant) }}"
           class="inline-flex items-center gap-1 text-[13px] font-medium text-slate-500 transition hover:text-slate-900">
            <span class="rotate-90">@include('partials.icon', ['name' => 'chevron', 'class' => 'h-3.5 w-3.5'])</span>
            Products
        </a>
        <h2 class="page-title mt-1">{{ $product ? 'Edit product' : 'Add product' }}</h2>
        <p class="mt-1 text-sm text-slate-500">
            {{ $product ? $product->name . ' · changes apply to POS, QR menu and storefront' : 'It will appear in POS, QR menu and your storefront' }}
        </p>
    </div>
    @if($product)
        <span class="{{ $product->is_available ? 'badge-green' : 'badge-red' }}">
            <span class="h-1.5 w-1.5 rounded-full {{ $product->is_available ? 'bg-emerald-500' : 'bg-rose-500' }}"></span>
            {{ $product->is_available ? 'Available' : 'Sold out' }}
        </span>
    @endif
</div>

@if($errors->any())
    <div class="mt-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
        <p class="font-semibold">Please fix the following:</p>
        <ul class="mt-1 list-inside list-disc">
            @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
        </ul>
    </div>
@endif

<form method="POST" enctype="multipart/form-data"
      action="{{ $product ? route('tenant.products.update', [$tenant, $product]) : route('tenant.products.store', $tenant) }}"
      class="mt-5 grid items-start gap-4 lg:grid-cols-3">
    @csrf
    @if($product) @method('PUT') @endif

    {{-- main column --}}
    <div class="space-y-4 lg:col-span-2">
        <section class="card p-4 sm:p-5">
            <h3 class="section-title">Basic details</h3>
            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label class="label" for="name">Product name <span class="text-rose-500">*</span></label>
                    <input id="name" name="name" required value="{{ old('name', $product?->name) }}"
                           class="input" placeholder="e.g. Chocolate Cake 500g">
                </div>
                <div>
                    <label class="label" for="category_id">Category</label>
                    <select id="category_id" name="category_id" class="input">
                        <option value="">No category</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}" @selected(old('category_id', $product?->category_id) == $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <span class="label">Food type</span>
                    <div class="flex flex-wrap gap-1.5">
                        @foreach(['veg' => ['Veg', 'bg-emerald-600'], 'non_veg' => ['Non-veg', 'bg-rose-600'], 'egg' => ['Egg', 'bg-amber-500'], 'na' => ['N/A', 'bg-slate-300']] as $value => [$label, $dot])
                            <label class="cursor-pointer">
                                <input type="radio" name="food_type" value="{{ $value }}" class="peer sr-only"
                                       @checked(old('food_type', $product?->food_type ?? 'veg') === $value)>
                                <span class="inline-flex items-center gap-1.5 rounded-lg px-3 py-2 text-sm font-medium text-slate-600 ring-1 ring-inset ring-slate-300 transition hover:bg-slate-50 peer-checked:bg-indigo-50 peer-checked:text-indigo-700 peer-checked:ring-indigo-600">
                                    <span class="h-2 w-2 rounded-full {{ $dot }}"></span>{{ $label }}
                                </span>
                            </label>
                        @endforeach
                    </div>
                </div>
                <div class="sm:col-span-2">
                    <label class="label" for="description">Description</label>
                    <textarea id="description" name="description" rows="3" maxlength="500" class="input"
                              placeholder="Short line customers see on the QR menu and storefront">{{ old('description', $product?->description) }}</textarea>
                </div>
            </div>
        </section>

        <section class="card p-4 sm:p-5">
            <h3 class="section-title">Pricing and tax</h3>
            <div class="mt-4 grid gap-4 sm:grid-cols-3">
                <div>
                    <label class="label" for="price">Selling price <span class="text-rose-500">*</span></label>
                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-sm text-slate-400">₹</span>
                        <input id="price" name="price" type="number" step="0.01" min="0" required
                               value="{{ old('price', $product?->price) }}" class="input !pl-7 tabular-nums" placeholder="0">
                    </div>
                </div>
                <div>
                    <label class="label" for="cost_price">Cost price</label>
                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-sm text-slate-400">₹</span>
                        <input id="cost_price" name="cost_price" type="number" step="0.01" min="0"
                               value="{{ old('cost_price', $product?->cost_price ?? 0) }}" class="input !pl-7 tabular-nums" placeholder="0">
                    </div>
                    <p class="mt-1 text-[12px] text-slate-400">Used for profit reports</p>
                </div>
                <div>
                    <label class="label" for="tax_percent">Tax (GST)</label>
                    <div class="relative">
                        <input id="tax_percent" name="tax_percent" type="number" step="0.01" min="0" max="28"
                               value="{{ old('tax_percent', $product?->tax_percent ?? $tenant->tax_percent) }}"
                               class="input !pr-8 tabular-nums" placeholder="0">
                        <span class="pointer-events-none absolute inset-y-0 right-3 flex items-center text-sm text-slate-400">%</span>
                    </div>
                </div>
            </div>
            <p id="margin-hint" class="mt-3 hidden text-[13px] text-slate-500"></p>
        </section>

        <section class="card p-4 sm:p-5">
            <h3 class="section-title">Inventory</h3>
            <p class="mt-0.5 text-[12.5px] text-slate-500">Leave stock blank if you do not track quantity for this item.</p>
            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="label" for="stock_qty">Stock quantity</label>
                    <input id="stock_qty" name="stock_qty" type="number" min="0"
                           value="{{ old('stock_qty', $product?->stock_qty) }}" class="input tabular-nums" placeholder="Not tracked">
                </div>
                <div>
                    <label class="label" for="unit">Unit</label>
                    <input id="unit" name="unit" value="{{ old('unit', $product?->unit ?? 'pc') }}"
                           class="input" placeholder="pc / kg / plate" list="unit-suggestions">
                    <datalist id="unit-suggestions">
                        <option value="pc"></option><option value="plate"></option><option value="kg"></option>
                        <option value="g"></option><option value="litre"></option><option value="box"></option>
                    </datalist>
                </div>
            </div>
        </section>
    </div>

    {{-- side column --}}
    <div class="space-y-4">
        <section class="card p-4 sm:p-5">
            <h3 class="section-title">Photo</h3>
            <div class="mt-3 overflow-hidden rounded-xl bg-slate-100 ring-1 ring-slate-200">
                <img loading="lazy" decoding="async" id="img-preview" src="{{ $product?->image_url ?? '' }}" alt="Product photo"
                     class="aspect-[4/3] w-full object-cover {{ $product ? '' : 'hidden' }}">
                <div id="img-placeholder" class="{{ $product ? 'hidden' : '' }} grid aspect-[4/3] place-items-center text-slate-400">
                    <span class="text-center">
                        @include('partials.icon', ['name' => 'cube', 'class' => 'mx-auto h-8 w-8'])
                        <span class="mt-2 block text-[13px]">No photo yet</span>
                    </span>
                </div>
            </div>
            <label class="btn-secondary mt-3 w-full cursor-pointer">
                @include('partials.icon', ['name' => 'plus', 'class' => 'h-4 w-4'])
                {{ $product?->image ? 'Replace photo' : 'Upload photo' }}
                <input name="image" type="file" accept="image/*" class="sr-only" onchange="previewImage(this)">
            </label>
            <p class="mt-2 text-[12px] text-slate-400">JPG or PNG, up to 2 MB. A matching photo is used automatically if you skip this.</p>
        </section>

        <section class="card p-4 sm:p-5">
            <h3 class="section-title">Visibility</h3>
            <div class="mt-2 divide-y divide-slate-100">
                <label class="flex cursor-pointer items-center justify-between gap-3 py-3">
                    <span>
                        <span class="block text-sm font-medium text-slate-900">Available for sale</span>
                        <span class="block text-[12.5px] text-slate-500">Off means sold out everywhere</span>
                    </span>
                    <input type="checkbox" name="is_available" value="1" class="peer sr-only"
                           @checked(old('is_available', $product?->is_available ?? true))>
                    <span class="relative h-6 w-11 shrink-0 rounded-full bg-slate-200 transition after:absolute after:left-0.5 after:top-0.5 after:h-5 after:w-5 after:rounded-full after:bg-white after:shadow after:transition peer-checked:bg-indigo-600 peer-checked:after:translate-x-5"></span>
                </label>
                <label class="flex cursor-pointer items-center justify-between gap-3 py-3">
                    <span>
                        <span class="block text-sm font-medium text-slate-900">Featured</span>
                        <span class="block text-[12.5px] text-slate-500">Highlighted on the QR menu</span>
                    </span>
                    <input type="checkbox" name="is_featured" value="1" class="peer sr-only"
                           @checked(old('is_featured', $product?->is_featured))>
                    <span class="relative h-6 w-11 shrink-0 rounded-full bg-slate-200 transition after:absolute after:left-0.5 after:top-0.5 after:h-5 after:w-5 after:rounded-full after:bg-white after:shadow after:transition peer-checked:bg-indigo-600 peer-checked:after:translate-x-5"></span>
                </label>
            </div>
        </section>

        <div class="card p-4 sm:p-5">
            <button class="btn-primary w-full">
                @include('partials.icon', ['name' => 'check', 'class' => 'h-4 w-4'])
                {{ $product ? 'Save changes' : 'Add product' }}
            </button>
            <a href="{{ route('tenant.products.index', $tenant) }}" class="btn-secondary mt-2 w-full">Cancel</a>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script>
    function previewImage(input) {
        if (!input.files[0]) return;
        const img = document.getElementById('img-preview');
        img.src = URL.createObjectURL(input.files[0]);
        img.classList.remove('hidden');
        document.getElementById('img-placeholder').classList.add('hidden');
    }

    // live margin hint from price vs cost
    (function () {
        const price = document.getElementById('price');
        const cost = document.getElementById('cost_price');
        const hint = document.getElementById('margin-hint');
        function update() {
            const p = parseFloat(price.value), c = parseFloat(cost.value);
            if (!p || isNaN(c)) { hint.classList.add('hidden'); return; }
            const margin = p - c, pct = Math.round(margin / p * 100);
            hint.textContent = 'Margin ₹' + margin.toLocaleString('en-IN') + ' per unit (' + pct + '%)';
            hint.className = 'mt-3 text-[13px] font-medium ' + (margin >= 0 ? 'text-emerald-600' : 'text-rose-600');
        }
        price.addEventListener('input', update);
        cost.addEventListener('input', update);
        update();
    })();
</script>
@endpush
