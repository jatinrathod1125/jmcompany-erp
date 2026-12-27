<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\Tenant;
use App\Models\PlatformCoupon;
use App\Models\SubscriptionPayment;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class SubscriptionController extends Controller
{
    public function show(Tenant $tenant)
    {
        return view('tenant.subscription', [
            'tenant' => $tenant->load('plan'),
            'plans' => \Illuminate\Support\Facades\Cache::remember('jm.plans.all', now()->addHour(),
                fn () => Plan::orderBy('price')->get()),
            'userCount' => $tenant->users()->count(),
            'productCount' => $tenant->products()->count(),
        ]);
    }

    // demo payment: in real life Razorpay/Stripe checkout goes here
    public function upgrade(Request $request, Tenant $tenant)
    {
        $data = $request->validate([
            'plan' => ['required', 'exists:plans,slug'],
            'coupon_code' => ['nullable', 'string', 'max:40'],
        ]);
        $plan = Plan::where('slug', $data['plan'])->firstOrFail();

        // platform coupon (super admin > Coupons) applies to demo checkout
        $coupon = PlatformCoupon::findUsable($data['coupon_code'] ?? null);
        $discount = $coupon?->discountFor((float) $plan->price, $plan->slug) ?? 0;
        if (($data['coupon_code'] ?? null) && $discount <= 0) {
            return back()->with('error', 'That coupon is not valid for this plan.');
        }

        $tenant->update(['plan_id' => $plan->id]);
        if ($coupon && $discount > 0) $coupon->increment('used_count');
        // billing record so super admin Billing shows real history;
        // Razorpay webhook will write the same row shape later
        SubscriptionPayment::create([
            'tenant_id' => $tenant->id, 'plan_id' => $plan->id,
            'amount' => max(0, $plan->price - $discount), 'discount' => $discount,
            'status' => 'paid', 'method' => 'demo',
            'reference' => 'DEMO-' . strtoupper(Str::random(10)),
            'coupon_code' => $coupon?->code,
            'period_start' => now()->toDateString(),
            'period_end' => now()->addMonth()->toDateString(),
            'paid_at' => now(),
            'notes' => 'Demo checkout (no real payment)',
        ]);
        $tenant->logActivity('subscription', "Plan changed to {$plan->name}");

        return back()->with('success', "You are now on the {$plan->name} plan. (Demo payment)");
    }
}
