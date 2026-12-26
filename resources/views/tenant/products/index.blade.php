@extends('layouts.tenant')
@php
    $tenantType = strtolower(trim((string) $tenant->business_type));
    $isSalon = $tenantType === 'salon';
    $isPharmacy = $tenantType === 'pharmacy';
    $isFood = in_array($tenantType, ['bakery', 'cafe', 'restaurant'], true);
    $catalogLabel = $isSalon ? 'Products / Services' : 'Products';
    $itemLabel = $isSalon ? 'service / product' : ($isPharmacy ? 'medicine / product' : 'product');
    $aiImportLabel = $isSalon ? 'AI Service Import' : ($isFood ? 'AI Menu Import' : 'AI Product Import');
    // veg dot and recipes are food-only; pharmacy / salon never see them
    $showFoodType = ! $isSalon && ! $isPharmacy;
    $unavailableLabel = $isSalon ? 'Unavailable' : 'Sold out';
@endphp
@section('title', $catalogLabel)
@section('heading', $catalogLabel)
@section('content')

{{-- header actions --}}
<div class="flex flex-wrap items-end justify-between gap-3">
    <div>
        <h2 class="page-title">{{ $catalogLabel }}</h2>
        <p class="mt-1 text-sm text-slate-500">
            {{ number_format($products->total()) }} item{{ $products->total() == 1 ? '' : 's' }}
            {{ $isFood ? 'on your menu · shown in POS, QR menu and storefront' : 'in your catalogue · shown in POS and storefront' }}
        </p>
    </div>
    <div class="flex gap-2">
        <a href="{{ route('tenant.menu-import', $tenant) }}" class="btn-secondary">
            @include('partials.icon', ['name' => 'sparkles', 'class' => 'h-4 w-4'])
            {{ $aiImportLabel }}
        </a>
        <a href="{{ route('tenant.products.create', $tenant) }}" class="btn-primary">
            @include('partials.icon', ['name' => 'plus', 'class' => 'h-4 w-4'])
            Add {{ $itemLabel }}
        </a>
    </div>
</div>

{{-- filter bar --}}
<form id="filter-form" method="GET" class="card mt-5 flex flex-wrap items-center gap-2 p-3">
    <div class="relative min-w-[220px] flex-1">
        <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400">
            @include('partials.icon', ['name' => 'search', 'class' => 'h-4 w-4'])
        </span>
        <input id="product-search" name="search" value="{{ request('search') }}" autocomplete="off"
               class="input !pl-9" placeholder="Search by {{ $itemLabel }} name…">
    </div>
    <select id="product-category" name="category" class="input !w-auto min-w-[180px]">
        <option value="">All categories</option>
        @foreach($categories as $category)
            <option value="{{ $category->id }}" @selected(request('category') == $category->id)>{{ $category->name }}</option>
        @endforeach
    </select>
    <button class="btn-secondary">Search</button>
    @if(request('search') || request('category'))
        <a href="{{ route('tenant.products.index', $tenant) }}" class="text-sm font-medium text-slate-500 hover:text-slate-900">Clear</a>
    @endif
    <span id="filter-loading" class="hidden text-[13px] text-slate-400">Loading…</span>
</form>

<div id="products-results">
    {{-- table --}}
    <div class="card mt-4 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[860px]">
                <thead>
                    <tr>
                        <th class="th">{{ $isSalon ? 'Service / Product' : 'Product' }}</th>
                        <th class="th">Category</th>
                        <th class="th !text-right">Price</th>
                        <th class="th w-44">Stock</th>
                        <th class="th">Status</th>
                        <th class="th !text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($products as $product)
                        @php
                            $isLow = $product->stock_qty !== null && $product->stock_qty <= $product->low_stock_alert;
                            $stockPct = $product->stock_qty === null ? 0
                                : min(100, round($product->stock_qty / max($product->stock_qty, ($product->low_stock_alert ?: 5) * 3, 1) * 100));
                            $foodDot = match ($product->food_type) {
                                'veg' => 'border-emerald-600 bg-emerald-600',
                                'non_veg' => 'border-rose-600 bg-rose-600',
                                'egg' => 'border-amber-500 bg-amber-500',
                                default => 'border-slate-300 bg-slate-300',
                            };
                        @endphp
                        <tr class="transition hover:bg-slate-50 {{ $product->is_available ? '' : 'opacity-60' }}">
                            <td class="td">
                                <div class="flex items-center gap-3">
                                    <img loading="lazy" decoding="async" src="{{ $product->image_url }}" alt="{{ $product->name }}"
                                         class="h-11 w-11 shrink-0 rounded-lg object-cover ring-1 ring-slate-200">
                                    <div class="min-w-0">
                                        <p class="flex items-center gap-1.5 font-semibold text-slate-900">
                                            @if($showFoodType)
                                            <span class="grid h-3.5 w-3.5 shrink-0 place-items-center rounded-[3px] border {{ explode(' ', $foodDot)[0] }}" title="{{ str_replace('_', '-', $product->food_type) }}">
                                                <span class="h-1.5 w-1.5 rounded-full {{ explode(' ', $foodDot)[1] }}"></span>
                                            </span>
                                            @endif
                                            <span class="truncate">{{ $product->name }}</span>
                                            @if($product->is_featured)<span class="badge-indigo shrink-0">Featured</span>@endif
                                        </p>
                                        <p class="mt-0.5 max-w-[320px] truncate text-[12.5px] text-slate-400">
                                            @if($product->variants->isNotEmpty())
                                                {{ $product->variants->map(fn ($v) => $v->name . ' ₹' . number_format($v->price))->join(' · ') }}
                                            @else
                                                {{ $product->description ?: 'No description' }}
                                            @endif
                                        </p>
                                    </div>
                                </div>
                            </td>
                            <td class="td">
                                @if($product->category)
                                    <span class="badge-slate">{{ $product->category->name }}</span>
                                @else
                                    <span class="text-slate-400">—</span>
                                @endif
                            </td>
                            <td class="td text-right">
                                <span class="font-semibold tabular-nums text-slate-900">₹{{ number_format($product->price) }}</span>
                                <span class="block text-[12px] tabular-nums text-slate-400">
                                    cost ₹{{ number_format($product->cost_price) }} · GST {{ rtrim(rtrim(number_format($product->tax_percent, 2), '0'), '.') }}%
                                </span>
                            </td>
                            <td class="td">
                                @if($product->stock_qty === null)
                                    <span class="text-slate-400">Not tracked</span>
                                @else
                                    <div class="flex items-baseline justify-between gap-2">
                                        <span class="font-medium tabular-nums {{ $isLow ? 'text-rose-600' : 'text-slate-900' }}">
                                            {{ $product->stock_qty }} <span class="text-[12px] font-normal text-slate-400">{{ $product->unit }}</span>
                                        </span>
                                        @if($isLow)<span class="badge-red">Low</span>@endif
                                    </div>
                                    <div class="mt-1.5 h-1.5 overflow-hidden rounded-full bg-slate-100">
                                        <div class="h-full rounded-full {{ $product->stock_qty <= 0 ? 'bg-rose-500' : ($isLow ? 'bg-amber-500' : 'bg-emerald-500') }}"
                                             style="width: {{ $stockPct }}%"></div>
                                    </div>
                                @endif
                            </td>
                            <td class="td">
                                <button type="button"
                                        class="toggle-available {{ $product->is_available ? 'badge-green' : 'badge-red' }} cursor-pointer transition hover:opacity-80 disabled:opacity-50"
                                        data-url="{{ route('tenant.products.toggle', [$tenant, $product]) }}"
                                        data-unavailable-label="{{ $unavailableLabel }}"
                                        title="Click to toggle availability">
                                    <span class="h-1.5 w-1.5 rounded-full {{ $product->is_available ? 'bg-emerald-500' : 'bg-rose-500' }}"></span>
                                    <span class="toggle-label">{{ $product->is_available ? 'Available' : $unavailableLabel }}</span>
                                </button>
                            </td>
                            <td class="td">
                                <div class="flex items-center justify-end gap-1 text-sm font-medium">
                                    <a href="{{ route('tenant.products.edit', [$tenant, $product]) }}"
                                       class="rounded-md px-2 py-1 text-indigo-600 transition hover:bg-indigo-50">Edit</a>
                                    @if($isFood)
                                    <a href="{{ route('tenant.recipes.edit', [$tenant, $product]) }}"
                                       class="rounded-md px-2 py-1 text-slate-600 transition hover:bg-slate-100">Recipe</a>
                                    @endif
                                    <form method="POST" action="{{ route('tenant.products.destroy', [$tenant, $product]) }}"
                                          onsubmit="return confirm('Delete {{ addslashes($product->name) }}?')">
                                        @csrf @method('DELETE')
                                        <button class="rounded-md px-2 py-1 text-rose-600 transition hover:bg-rose-50">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="td !py-12 text-center">
                                <span class="mx-auto grid h-10 w-10 place-items-center rounded-lg bg-slate-100 text-slate-400">
                                    @include('partials.icon', ['name' => 'cube', 'class' => 'h-5 w-5'])
                                </span>
                                <p class="mt-3 font-medium text-slate-900">
                                    {{ request('search') || request('category')
                                        ? 'No ' . strtolower($catalogLabel) . ' match your filters'
                                        : 'No ' . strtolower($catalogLabel) . ' yet' }}
                                </p>
                                <p class="mt-0.5 text-[13px] text-slate-500">
                                    Add items manually, or import your full {{ $isFood ? 'menu' : 'catalogue' }} with AI in one go.
                                </p>
                                <div class="mt-4 flex justify-center gap-2">
                                    <a href="{{ route('tenant.menu-import', $tenant) }}" class="btn-secondary !py-1.5 text-[13px]">
                                        @include('partials.icon', ['name' => 'sparkles', 'class' => 'h-4 w-4'])
                                        {{ $aiImportLabel }}
                                    </a>
                                    <a href="{{ route('tenant.products.create', $tenant) }}" class="btn-primary !py-1.5 text-[13px]">
                                        @include('partials.icon', ['name' => 'plus', 'class' => 'h-4 w-4'])
                                        Add {{ $itemLabel }}
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
        <p class="text-[13px] tabular-nums text-slate-500">
            Showing {{ $products->firstItem() ?? 0 }}–{{ $products->lastItem() ?? 0 }} of {{ number_format($products->total()) }}
        </p>
        <div class="products-pagination">{{ $products->links() }}</div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    // availability toggle (delegated, survives AJAX result swaps)
    $(document).on('click', '.toggle-available', function () {
        const btn = $(this);
        btn.prop('disabled', true);
        $.post(btn.data('url'), { _token: $('meta[name=csrf-token]').attr('content') }, function (res) {
            btn.removeClass('badge-green badge-red')
               .addClass(res.available ? 'badge-green' : 'badge-red')
               .find('.toggle-label').text(res.available ? 'Available' : (btn.data('unavailable-label') || 'Sold out'));
            btn.find('span').first()
               .removeClass('bg-emerald-500 bg-rose-500')
               .addClass(res.available ? 'bg-emerald-500' : 'bg-rose-500');
            btn.closest('tr').toggleClass('opacity-60', !res.available);
        }).always(function () { btn.prop('disabled', false); });
    });

    // live search / category / pagination without a full reload
    (function () {
        const form = document.getElementById('filter-form');
        const results = document.getElementById('products-results');
        const loading = document.getElementById('filter-loading');
        let timer, request;

        function load(url) {
            if (request) request.abort();
            loading.classList.remove('hidden');
            request = $.get(url, function (html) {
                const next = new DOMParser().parseFromString(html, 'text/html')
                    .getElementById('products-results');
                if (next) {
                    results.innerHTML = next.innerHTML;
                    history.replaceState(null, '', url);
                }
            }).fail(function (xhr) {
                if (xhr.statusText !== 'abort') window.location = url;
            }).always(function () { loading.classList.add('hidden'); });
        }

        function filterUrl() {
            const params = new URLSearchParams(new FormData(form));
            [...params.keys()].forEach(k => { if (!params.get(k)) params.delete(k); });
            const qs = params.toString();
            return window.location.pathname + (qs ? '?' + qs : '');
        }

        document.getElementById('product-search').addEventListener('input', function () {
            clearTimeout(timer);
            timer = setTimeout(() => load(filterUrl()), 350);
        });
        document.getElementById('product-category').addEventListener('change', () => load(filterUrl()));
        form.addEventListener('submit', function (e) { e.preventDefault(); load(filterUrl()); });
        results.addEventListener('click', function (e) {
            const link = e.target.closest('.products-pagination a');
            if (link) { e.preventDefault(); load(link.href); }
        });
    })();
</script>
@endpush
