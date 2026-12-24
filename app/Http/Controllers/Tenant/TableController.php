<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\DiningTable;
use App\Models\Tenant;
use Illuminate\Http\Request;

// Module 18: dining tables
class TableController extends Controller
{
    public function index(Tenant $tenant)
    {
        return view('tenant.tables.index', [
            'tenant' => $tenant,
            'tables' => $tenant->diningTables()->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request, Tenant $tenant)
    {
        $tenant->diningTables()->create($request->validate([
            'name' => 'required|string|max:40',
            'capacity' => 'required|integer|min:1|max:50',
        ]));

        return back()->with('success', 'Table added.');
    }

    public function update(Request $request, Tenant $tenant, DiningTable $table)
    {
        abort_unless($table->tenant_id === $tenant->id, 404);
        $table->update($request->validate([
            'status' => 'required|in:free,occupied,reserved',
        ]));

        return back()->with('success', "{$table->name} is now {$table->status}.");
    }

    public function destroy(Tenant $tenant, DiningTable $table)
    {
        abort_unless($table->tenant_id === $tenant->id, 404);
        $table->delete();

        return back()->with('success', 'Table deleted.');
    }
}
