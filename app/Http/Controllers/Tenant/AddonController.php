<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Addon;
use App\Models\Tenant;
use Illuminate\Http\Request;

// Module 12: add-ons shown in POS cart
class AddonController extends Controller
{
    public function index(Tenant $tenant)
    {
        return view('tenant.addons.index', [
            'tenant' => $tenant,
            'addons' => $tenant->addons()->latest()->get(),
        ]);
    }

    public function store(Request $request, Tenant $tenant)
    {
        $tenant->addons()->create($request->validate([
            'name' => 'required|string|max:80',
            'price' => 'required|numeric|min:0',
        ]));

        return back()->with('success', 'Add-on added.');
    }

    public function update(Request $request, Tenant $tenant, Addon $addon)
    {
        abort_unless($addon->tenant_id === $tenant->id, 404);
        $addon->update($request->validate([
            'name' => 'required|string|max:80',
            'price' => 'required|numeric|min:0',
        ]) + ['is_active' => $request->boolean('is_active')]);

        return back()->with('success', 'Add-on updated.');
    }

    public function destroy(Tenant $tenant, Addon $addon)
    {
        abort_unless($addon->tenant_id === $tenant->id, 404);
        $addon->delete();

        return back()->with('success', 'Add-on deleted.');
    }
}
