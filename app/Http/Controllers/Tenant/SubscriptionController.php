<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\Tenant;
use Illuminate\Http\Request;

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
        $plan = Plan::where('slug', $request->validate([
            'plan' => ['required', 'exists:plans,slug'],
        ])['plan'])->firstOrFail();

        $tenant->update(['plan_id' => $plan->id]);
        $tenant->logActivity('subscription', "Plan changed to {$plan->name}");

        return back()->with('success', "You are now on the {$plan->name} plan. (Demo payment)");
    }
}
