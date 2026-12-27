<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Support\MenuImportParser;
use Illuminate\Http\Request;

// Module 15: AI menu import - upload -> review grid -> confirm
class MenuImportController extends Controller
{
    public function show(Tenant $tenant)
    {
        if (! $tenant->hasFeature('ai_import')) {
            return redirect()->route('tenant.subscription', $tenant)
                ->with('error', 'AI import is a Growth feature. Upgrade to use it.');
        }
        return view('tenant.menu-import', [
            'tenant' => $tenant,
            'sample' => MenuImportParser::sampleMenu(),
            'providers' => MenuImportParser::providers(),
            'activeProvider' => MenuImportParser::activeProvider(),
        ]);
    }

    public function parse(Request $request, Tenant $tenant)
    {
        $request->validate([
            'menu_file' => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf,txt|max:8192',
            'menu_text' => 'nullable|string|max:20000',
        ]);

        if (! $request->hasFile('menu_file') && ! trim($request->menu_text ?? '')) {
            return back()->with('error', 'Upload a menu photo/PDF or paste menu text first.');
        }

        $items = MenuImportParser::parse($request->file('menu_file'), $request->menu_text);

        if (! $items) {
            return back()->with('error', 'Could not read any items. Try clearer photo or paste the menu text.');
        }

        // keep in session, user reviews/edits before anything is saved
        session(['menu_import_items' => $items]);

        return view('tenant.menu-import-review', [
            'tenant' => $tenant, 'items' => $items,
        ]);
    }

    public function confirm(Request $request, Tenant $tenant)
    {
        $data = $request->validate([
            'items' => 'required|array|min:1',
            'items.*.name' => 'required|string|max:120',
            'items.*.category' => 'nullable|string|max:80',
            'items.*.price' => 'required|numeric|min:0',
            'items.*.food_type' => 'nullable|in:veg,non_veg,egg,na',
            'items.*.include' => 'nullable|boolean',
        ]);

        $created = 0;
        foreach ($data['items'] as $row) {
            if (empty($row['include'])) continue;

            $category = $tenant->categories()->firstOrCreate(
                ['name' => $row['category'] ?: 'General'],
                ['sort_order' => $tenant->categories()->count() + 1]
            );

            $tenant->products()->updateOrCreate(
                ['name' => $row['name']],
                ['category_id' => $category->id, 'price' => $row['price'],
                 'food_type' => $row['food_type'] ?? 'veg',
                 'tax_percent' => $tenant->tax_percent, 'is_available' => true]
            );
            $created++;
        }

        session()->forget('menu_import_items');
        $tenant->logActivity('menu', "AI menu import added {$created} products");

        return redirect()->route('tenant.products.index', $tenant)
            ->with('success', "{$created} products imported from menu.");
    }
}
