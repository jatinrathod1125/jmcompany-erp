<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Tenant;
use Illuminate\Http\Request;

// Module 9: menu categories
class CategoryController extends Controller
{
    public function index(Tenant $tenant)
    {
        return view('tenant.categories.index', [
            'tenant' => $tenant,
            'categories' => $tenant->categories()->withCount('products')
                ->orderBy('sort_order')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request, Tenant $tenant)
    {
        $data = $request->validate([
            'name' => 'required|string|max:80',
            'icon' => 'nullable|string|max:8',
        ]);

        $tenant->categories()->create($data + [
            'sort_order' => $tenant->categories()->count() + 1,
        ]);
        $tenant->logActivity('menu', "Category added: {$data['name']}");

        return back()->with('success', 'Category added.');
    }

    public function update(Request $request, Tenant $tenant, Category $category)
    {
        abort_unless($category->tenant_id === $tenant->id, 404);

        $category->update($request->validate([
            'name' => 'required|string|max:80',
            'icon' => 'nullable|string|max:8',
            'is_active' => 'nullable|boolean',
        ]) + ['is_active' => $request->boolean('is_active')]);

        return back()->with('success', 'Category updated.');
    }

    public function destroy(Tenant $tenant, Category $category)
    {
        abort_unless($category->tenant_id === $tenant->id, 404);
        $category->delete(); // products keep working, category becomes null

        return back()->with('success', 'Category deleted.');
    }
}
