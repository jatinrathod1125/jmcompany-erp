@extends('layouts.tenant')
@section('title', 'Products')
@section('heading', 'Products / Menu')
@section('content')

<div class="flex flex-wrap items-center gap-3 mb-5">
    <form method="GET" class="flex flex-1 min-w-[240px] gap-2">
        <input name="search" value="{{ request('search') }}" class="input" placeholder="Search product...">
        <select name="category" class="input !w-auto" onchange="this.form.submit()">
            <option value="">All categories</option>
            @foreach($categories as $category)
                <option value="{{ $category->id }}" @selected(request('category') == $category->id)>{{ $category->name }}</option>
            @endforeach
        </select>
        <button class="btn-ghost">Search</button>
    </form>
    <a href="{{ route('tenant.menu-import', $tenant) }}" class="btn-ghost">✨ AI Import</a>
    <a href="{{ route('tenant.products.create', $tenant) }}" class="btn-primary">+ Add Product</a>
</div>

<div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-4 gap-4">
    @forelse($products as $product)
        <div class="card overflow-hidden {{ $product->is_available ? '' : 'opacity-60' }}">
            @if($product->image)
                <img src="{{ $product->image_url }}" alt="{{ $product->name }}" class="h-32 w-full object-cover">
            @else
                <div class="h-32 brand-gradient grid place-items-center text-white text-4xl font-extrabold">
                    {{ strtoupper(substr($product->name, 0, 1)) }}
                </div>
            @endif
            <div class="p-4">
                <div class="flex items-start gap-2">
                    <span class="mt-0.5 h-4 w-4 shrink-0 rounded border-2 grid place-items-center {{ $product->food_type === 'veg' ? 'border-emerald-600' : 'border-rose-600' }}">
                        <span class="h-2 w-2 rounded-full {{ $product->food_type === 'veg' ? 'bg-emerald-600' : 'bg-rose-600' }}"></span>
                    </span>
                    <p class="font-bold leading-snug flex-1">{{ $product->name }}</p>
                </div>
                <p class="text-xs text-slate-400 mt-1">{{ $product->category?->name ?? 'No category' }}
                    @if($product->stock_qty !== null) · Stock {{ $product->stock_qty }} {{ $product->unit }} @endif
                </p>
                <div class="flex items-center justify-between mt-3">
                    <p class="text-indigo-600 font-extrabold text-lg">₹{{ number_format($product->price) }}</p>
                    <button class="toggle-available text-xs font-bold rounded-full px-3 py-1 {{ $product->is_available ? 'bg-emerald-50 text-emerald-600' : 'bg-rose-50 text-rose-600' }}"
                            data-url="{{ route('tenant.products.toggle', [$tenant, $product]) }}">
                        {{ $product->is_available ? 'Available' : 'Sold out' }}
                    </button>
                </div>
                @if($product->variants->isNotEmpty())
                    <p class="text-xs text-slate-500 mt-2">{{ $product->variants->map(fn($v) => $v->name . ' ₹' . number_format($v->price))->join(' · ') }}</p>
                @endif
                <div class="flex gap-3 mt-3 text-sm font-semibold">
                    <a href="{{ route('tenant.products.edit', [$tenant, $product]) }}" class="text-indigo-600">Edit</a>
                    <a href="{{ route('tenant.recipes.edit', [$tenant, $product]) }}" class="text-cyan-600">Recipe</a>
                    <form method="POST" action="{{ route('tenant.products.destroy', [$tenant, $product]) }}"
                          onsubmit="return confirm('Delete {{ $product->name }}?')">
                        @csrf @method('DELETE')
                        <button class="text-rose-500">Delete</button>
                    </form>
                </div>
            </div>
        </div>
    @empty
        <div class="card p-8 col-span-full text-center">
            <p class="text-4xl">🍽️</p>
            <p class="font-bold mt-2">No products yet</p>
            <p class="text-sm text-slate-500 mt-1">Add manually or import your full menu with AI in one go.</p>
            <a href="{{ route('tenant.menu-import', $tenant) }}" class="btn-primary mt-4">✨ Try AI Menu Import</a>
        </div>
    @endforelse
</div>

<div class="mt-5">{{ $products->links() }}</div>
@endsection

@push('scripts')
<script>
    // quick available toggle without page reload
    $('.toggle-available').on('click', function () {
        const btn = $(this);
        $.post(btn.data('url'), { _token: $('meta[name=csrf-token]').attr('content') }, function (res) {
            btn.text(res.available ? 'Available' : 'Sold out')
               .toggleClass('bg-emerald-50 text-emerald-600', res.available)
               .toggleClass('bg-rose-50 text-rose-600', !res.available);
        });
    });
</script>
@endpush
