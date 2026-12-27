<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Tenant;

// Module 65: public storefront — customers browse, build a cart
// and send the order on WhatsApp. No login, no payment gateway.
class StorefrontController extends Controller
{
    public function show(Tenant $tenant)
    {
        abort_if($tenant->isSuspended(), 404);
        if ($tenant->business_type === 'salon') return app(SalonBookingController::class)->publicStore($tenant);

        $categories = $tenant->categories()->where('is_active', true)
            ->with(['products' => fn ($q) => $q->where('is_available', true)
                ->orderByDesc('is_featured')->orderBy('name')->with('variants')])
            ->orderBy('sort_order')->get()
            ->filter(fn ($c) => $c->products->isNotEmpty());

        $phone = preg_replace('/\D/', '', $tenant->phone ?? '');
        if (strlen($phone) === 10) {
            $phone = '91' . $phone; // India default
        }

        return view('public.store', [
            'tenant' => $tenant, 'categories' => $categories,
            'featured' => $tenant->products()->where('is_available', true)
                ->where('is_featured', true)->with('variants')->take(8)->get(),
            'whatsapp' => $phone,
        ]);
    }

    // tenant-side page: share your store link + QR
    public function share(Tenant $tenant)
    {
        return view('tenant.extra.storefront', [
            'tenant' => $tenant,
            'storeUrl' => route('public.store', $tenant),
        ]);
    }
}
