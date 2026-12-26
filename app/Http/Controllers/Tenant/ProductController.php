<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Tenant;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Storage;

// Module 10: products / menu items
class ProductController extends Controller
{
    public function index(Request $request, Tenant $tenant)
    {
        $products = $tenant->products()->with(['category', 'variants'])
            ->when($request->search, fn ($q) => $q->where('name', 'like', "%{$request->search}%"))
            ->when($request->category, fn ($q) => $q->where('category_id', $request->category))
            ->latest()->paginate(24)->withQueryString();

        return view('tenant.products.index', [
            'tenant' => $tenant,
            'products' => $products,
            'categories' => $tenant->categories()->orderBy('sort_order')->get(['id', 'name']),
        ]);
    }

    public function create(Tenant $tenant)
    {
        return view('tenant.products.form', [
            'tenant' => $tenant, 'product' => null,
            'categories' => $tenant->categories()->orderBy('sort_order')->get(['id', 'name']),
        ]);
    }

    public function store(Request $request, Tenant $tenant)
    {
        // plan product limit, same style as staff limit
        if ($tenant->plan && $tenant->products()->count() >= $tenant->plan->max_products) {
            return back()->with('error', 'Product limit reached for your plan. Please upgrade.');
        }

        $data = $this->validated($request, $tenant);
        $data['image'] = $this->storeImage($request);

        $product = $tenant->products()->create($data);
        $tenant->logActivity('menu', "Product added: {$product->name}");

        return redirect()->route('tenant.products.index', $tenant)
            ->with('success', 'Product added.');
    }

    public function edit(Tenant $tenant, Product $product)
    {
        abort_unless($product->tenant_id === $tenant->id, 404);
        $product->loadMissing('category');

        return view('tenant.products.form', [
            'tenant' => $tenant, 'product' => $product,
            'categories' => $tenant->categories()->orderBy('sort_order')->get(['id', 'name']),
        ]);
    }

    public function update(Request $request, Tenant $tenant, Product $product)
    {
        abort_unless($product->tenant_id === $tenant->id, 404);

        $data = $this->validated($request, $tenant);
        if ($image = $this->storeImage($request)) {
            if ($product->image) Storage::disk('public')->delete($product->image);
            $data['image'] = $image;
        }

        $product->update($data);

        return redirect()->route('tenant.products.index', $tenant)
            ->with('success', 'Product updated.');
    }

    public function destroy(Tenant $tenant, Product $product)
    {
        abort_unless($product->tenant_id === $tenant->id, 404);
        if ($product->image) Storage::disk('public')->delete($product->image);
        $product->delete();

        return back()->with('success', 'Product deleted.');
    }

    // quick available / sold-out toggle from the list (jQuery ajax)
    public function toggle(Tenant $tenant, Product $product)
    {
        abort_unless($product->tenant_id === $tenant->id, 404);
        $product->update(['is_available' => ! $product->is_available]);

        return response()->json(['available' => $product->is_available]);
    }

    private function validated(Request $request, Tenant $tenant): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'category_id' => ['nullable', Rule::exists('categories', 'id')->where('tenant_id', $tenant->id)],
            'description' => 'nullable|string|max:500',
            'price' => 'required|numeric|min:0',
            'cost_price' => 'nullable|numeric|min:0',
            'tax_percent' => 'nullable|numeric|min:0|max:28',
            'food_type' => 'required|in:veg,non_veg,egg,na',
            'stock_qty' => 'nullable|integer|min:0',
            'unit' => 'nullable|string|max:20',
            'image' => 'nullable|image|max:2048',
        ]);

        unset($data['image']);
        $data['is_available'] = $request->boolean('is_available', true);
        $data['is_featured'] = $request->boolean('is_featured');
        $data['cost_price'] ??= 0;
        $data['tax_percent'] ??= $tenant->tax_percent;

        return $data;
    }

    private function storeImage(Request $request): ?string
    {
        return $request->hasFile('image')
            ? $request->file('image')->store('products', 'public')
            : null;
    }
}
