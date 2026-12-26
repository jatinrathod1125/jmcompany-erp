<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Combo;
use App\Models\Tenant;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

// Module 13: combos (bundle offers)
class ComboController extends Controller
{
    public function index(Tenant $tenant)
    {
        return view('tenant.combos.index', [
            'tenant' => $tenant,
            'combos' => $tenant->combos()->with('items.product')->latest()->get(),
            'products' => $tenant->products()->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request, Tenant $tenant)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'description' => 'nullable|string|max:300',
            'price' => 'required|numeric|min:0',
            'items' => 'required|array|min:1',
            'items.*.product_id' => ['required', Rule::exists('products', 'id')->where('tenant_id', $tenant->id)],
            'items.*.qty' => 'required|integer|min:1|max:20',
        ]);

        $combo = $tenant->combos()->create(collect($data)->except('items')->all());
        foreach ($data['items'] as $item) {
            $combo->items()->create($item);
        }

        return back()->with('success', 'Combo created.');
    }

    public function destroy(Tenant $tenant, Combo $combo)
    {
        abort_unless($combo->tenant_id === $tenant->id, 404);
        $combo->delete();

        return back()->with('success', 'Combo deleted.');
    }
}
