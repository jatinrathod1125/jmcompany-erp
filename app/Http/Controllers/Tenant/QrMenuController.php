<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Tenant;

// Module 16: QR menu - staff page with QR + public customer menu
class QrMenuController extends Controller
{
    public function show(Tenant $tenant)
    {
        $menuUrl = route('public.menu', $tenant);

        return view('tenant.qr-menu', [
            'tenant' => $tenant,
            'menuUrl' => $menuUrl,
            // free QR image service, no package needed
            'qrImage' => 'https://api.qrserver.com/v1/create-qr-code/?size=280x280&margin=10&data=' . urlencode($menuUrl),
        ]);
    }

    // public page customers open after scanning - no login
    public function publicMenu(Tenant $tenant)
    {
        abort_if($tenant->isSuspended(), 404);

        return view('public.menu', [
            'tenant' => $tenant,
            'categories' => $tenant->categories()->where('is_active', true)
                ->with(['products' => fn ($q) => $q->where('is_available', true)
                    ->orderByDesc('is_featured')->orderBy('name')->with('variants')])
                ->orderBy('sort_order')->get()
                ->filter(fn ($c) => $c->products->isNotEmpty()),
            'combos' => $tenant->combos()->where('is_active', true)->with('items.product')->get(),
        ]);
    }
}
