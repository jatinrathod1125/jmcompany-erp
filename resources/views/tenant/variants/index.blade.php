@extends('layouts.tenant')
@section('title', 'Variants')
@section('heading', 'Variants (Sizes)')
@section('content')

<form method="POST" action="{{ route('tenant.variants.store', $tenant) }}" class="card p-5 mb-5">
    @csrf
    <h3 class="section-title">Add variant</h3>
    <p class="text-sm text-slate-500">Same product, different size/price — Cake 500g ₹450, 1kg ₹850.</p>
    <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-3 mt-4">
        <select name="product_id" required class="input">
            <option value="">Select product</option>
            @foreach($products as $product)
                <option value="{{ $product->id }}">{{ $product->name }}</option>
            @endforeach
        </select>
        <input name="name" required class="input" placeholder="Variant name (500g)">
        <input name="price" type="number" step="0.01" min="0" required class="input" placeholder="Price ₹">
        <button class="btn-primary min-h-[44px]">@include('partials.icon', ['name' => 'plus', 'class' => 'h-4 w-4']) Add Variant</button>
    </div>
</form>

<div class="grid md:grid-cols-2 xl:grid-cols-3 gap-4">
    @foreach($products->filter(fn($p) => $p->variants->isNotEmpty()) as $product)
        <div class="card p-5">
            <p class="section-title">{{ $product->name }}</p>
            <p class="text-xs text-slate-400">Base price ₹{{ number_format($product->price) }}</p>
            <div class="mt-3 space-y-2">
                @foreach($product->variants as $variant)
                    <div class="flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2">
                        <span class="flex-1 font-semibold text-sm">{{ $variant->name }}</span>
                        <span class="font-bold text-slate-900">₹{{ number_format($variant->price) }}</span>
                        <form method="POST" action="{{ route('tenant.variants.destroy', [$tenant, $variant]) }}"
                              onsubmit="return confirm('Delete variant?')">
                            @csrf @method('DELETE')
                            <button class="min-h-[44px] min-w-[44px] text-rose-600 font-semibold" aria-label="Delete variant">×</button>
                        </form>
                    </div>
                @endforeach
            </div>
        </div>
    @endforeach
</div>
@if($products->every(fn($p) => $p->variants->isEmpty()))
    <div class="card p-8 text-center text-slate-500">No variants yet. Add size options for cakes, coffee, pizza...</div>
@endif
@endsection
