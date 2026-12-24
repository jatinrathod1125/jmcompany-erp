@extends('layouts.tenant')
@section('title', $product ? 'Edit Product' : 'Add Product')
@section('heading', $product ? 'Edit Product' : 'Add Product')
@section('content')

<form method="POST" enctype="multipart/form-data"
      action="{{ $product ? route('tenant.products.update', [$tenant, $product]) : route('tenant.products.store', $tenant) }}"
      class="card p-5 sm:p-6 max-w-3xl">
    @csrf
    @if($product) @method('PUT') @endif

    <div class="grid sm:grid-cols-2 gap-4">
        <div class="sm:col-span-2">
            <label class="label">Product name *</label>
            <input name="name" required value="{{ old('name', $product?->name) }}" class="input" placeholder="e.g. Chocolate Cake 500g">
        </div>
        <div>
            <label class="label">Category</label>
            <select name="category_id" class="input">
                <option value="">No category</option>
                @foreach($categories as $category)
                    <option value="{{ $category->id }}" @selected(old('category_id', $product?->category_id) == $category->id)>{{ $category->icon }} {{ $category->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="label">Food type</label>
            <select name="food_type" class="input">
                @foreach(['veg' => '🟢 Veg', 'non_veg' => '🔴 Non-veg', 'egg' => '🥚 Egg', 'na' => '— N/A'] as $value => $label)
                    <option value="{{ $value }}" @selected(old('food_type', $product?->food_type ?? 'veg') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="label">Selling price ₹ *</label>
            <input name="price" type="number" step="0.01" min="0" required value="{{ old('price', $product?->price) }}" class="input">
        </div>
        <div>
            <label class="label">Cost price ₹</label>
            <input name="cost_price" type="number" step="0.01" min="0" value="{{ old('cost_price', $product?->cost_price ?? 0) }}" class="input">
        </div>
        <div>
            <label class="label">Tax % (GST)</label>
            <input name="tax_percent" type="number" step="0.01" min="0" max="28" value="{{ old('tax_percent', $product?->tax_percent ?? $tenant->tax_percent) }}" class="input">
        </div>
        <div>
            <label class="label">Stock qty (blank = not tracked)</label>
            <input name="stock_qty" type="number" min="0" value="{{ old('stock_qty', $product?->stock_qty) }}" class="input">
        </div>
        <div>
            <label class="label">Unit</label>
            <input name="unit" value="{{ old('unit', $product?->unit ?? 'pc') }}" class="input" placeholder="pc / kg / plate">
        </div>
        <div>
            <label class="label">Photo</label>
            <input name="image" type="file" accept="image/*" class="input" onchange="previewImage(this)">
            @if($product?->image)
                <img id="img-preview" src="{{ $product->image_url }}" class="mt-2 h-24 rounded-xl object-cover">
            @else
                <img id="img-preview" class="mt-2 h-24 rounded-xl object-cover hidden">
            @endif
        </div>
        <div class="sm:col-span-2">
            <label class="label">Description</label>
            <textarea name="description" rows="2" class="input">{{ old('description', $product?->description) }}</textarea>
        </div>
        <label class="flex items-center gap-2 font-semibold text-sm">
            <input type="checkbox" name="is_available" value="1" class="rounded" @checked(old('is_available', $product?->is_available ?? true))> Available for sale
        </label>
        <label class="flex items-center gap-2 font-semibold text-sm">
            <input type="checkbox" name="is_featured" value="1" class="rounded" @checked(old('is_featured', $product?->is_featured))> Featured on QR menu
        </label>
    </div>

    @if($errors->any())
        <p class="mt-4 text-sm font-semibold text-rose-600">{{ $errors->first() }}</p>
    @endif

    <div class="flex gap-3 mt-6">
        <button class="btn-primary">{{ $product ? 'Save Changes' : 'Add Product' }}</button>
        <a href="{{ route('tenant.products.index', $tenant) }}" class="btn-ghost">Cancel</a>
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
    }
</script>
@endpush
