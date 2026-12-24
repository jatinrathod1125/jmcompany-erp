<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Coupon;
use App\Models\Tenant;
use Illuminate\Http\Request;

// Module 24: discount coupons (applied inside POS)
class CouponController extends Controller
{
    public function index(Tenant $tenant)
    {
        return view('tenant.coupons.index', [
            'tenant' => $tenant,
            'coupons' => $tenant->coupons()->latest()->get(),
        ]);
    }

    public function store(Request $request, Tenant $tenant)
    {
        $data = $request->validate([
            'code' => 'required|string|max:30',
            'type' => 'required|in:percent,flat',
            'value' => 'required|numeric|min:1',
            'min_order' => 'nullable|numeric|min:0',
            'max_discount' => 'nullable|numeric|min:0',
            'valid_till' => 'nullable|date',
        ]);
        $data['code'] = strtoupper(trim($data['code']));

        $tenant->coupons()->updateOrCreate(['code' => $data['code']], $data);

        return back()->with('success', 'Coupon saved.');
    }

    public function destroy(Tenant $tenant, Coupon $coupon)
    {
        abort_unless($coupon->tenant_id === $tenant->id, 404);
        $coupon->delete();

        return back()->with('success', 'Coupon deleted.');
    }
}
