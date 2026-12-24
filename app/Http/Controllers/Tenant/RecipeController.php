<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Recipe;
use App\Models\Tenant;
use Illuminate\Http\Request;

// Module 14: recipes - ingredient cost vs selling price = margin
class RecipeController extends Controller
{
    public function index(Tenant $tenant)
    {
        return view('tenant.recipes.index', [
            'tenant' => $tenant,
            'products' => $tenant->products()->with('recipe')->orderBy('name')->get(),
        ]);
    }

    public function edit(Tenant $tenant, Product $product)
    {
        abort_unless($product->tenant_id === $tenant->id, 404);

        return view('tenant.recipes.form', [
            'tenant' => $tenant, 'product' => $product,
            'recipe' => $product->recipe,
        ]);
    }

    public function update(Request $request, Tenant $tenant, Product $product)
    {
        abort_unless($product->tenant_id === $tenant->id, 404);

        $data = $request->validate([
            'ingredients' => 'required|array|min:1',
            'ingredients.*.name' => 'required|string|max:80',
            'ingredients.*.qty' => 'nullable|string|max:30',
            'ingredients.*.unit' => 'nullable|string|max:20',
            'ingredients.*.cost' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string|max:500',
        ]);

        Recipe::updateOrCreate(
            ['product_id' => $product->id],
            ['tenant_id' => $tenant->id] + $data
        );

        return redirect()->route('tenant.recipes.index', $tenant)
            ->with('success', 'Recipe saved.');
    }
}
