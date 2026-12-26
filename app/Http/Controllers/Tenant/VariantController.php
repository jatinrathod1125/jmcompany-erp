<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\ProductVariant;
use App\Models\Tenant;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

// Module 11: product variants (sizes) - managed from one screen
class VariantController extends Controller
{
    public function index(Tenant $tenant)
    {
        return view('tenant.variants.index', [
            'tenant' => $tenant,
            'products' => $tenant->products()->with('variants')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request, Tenant $tenant)
    {
        $data = $request->validate([
            'product_id' => ['required', Rule::exists('products', 'id')->where('tenant_id', $tenant->id)],
            'name' => 'required|string|max:60',
            'price' => 'required|numeric|min:0',
        ]);

        $tenant->products()->findOrFail($data['product_id'])
            ->variants()->create($data + ['tenant_id' => $tenant->id]);

        return back()->with('success', 'Variant added.');
    }

    public function destroy(Tenant $tenant, ProductVariant $variant)
    {
        abort_unless($variant->tenant_id === $tenant->id, 404);
        $variant->delete();

        return back()->with('success', 'Variant deleted.');
    }
}
