<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

// Modules 33-35, 39-40: customers, history, loyalty, birthdays, groups
class CustomerController extends Controller
{
    // manual loyalty minting caps (points are future discount money)
    public const MAX_MANUAL_MINT = 1000;
    public const MAX_BALANCE = 100000;

    public function index(Request $request, Tenant $tenant)
    {
        $customers = $tenant->customers()
            ->when($request->search, fn ($q, $s) => $q->where(fn ($w) =>
                $w->where('name', 'like', "%$s%")->orWhere('phone', 'like', "%$s%")))
            ->when($request->group, fn ($q, $g) => $q->where('group_name', $g))
            ->latest()->paginate(20)->withQueryString();

        return view('tenant.customers.index', [
            'tenant' => $tenant,
            'customers' => $customers,
            'groups' => $tenant->customers()->distinct()->pluck('group_name'),
            'stats' => [
                'total' => $tenant->customers()->count(),
                'points' => $tenant->customers()->sum('loyalty_points'),
                'due' => (float) $tenant->invoices()->whereIn('status', ['unpaid', 'partial'])
                    ->selectRaw('COALESCE(SUM(CASE WHEN total > paid_amount THEN total - paid_amount ELSE 0 END), 0) as due')
                    ->value('due'),
            ],
        ]);
    }

    public function store(Request $request, Tenant $tenant)
    {
        $data = $this->validateCustomer($request);
        // same phone = same customer, just update details
        if (!empty($data['phone'])) {
            $tenant->customers()->updateOrCreate(['phone' => $data['phone']], $data);
        } else {
            $tenant->customers()->create($data);
        }
        return back()->with('success', 'Customer saved.');
    }

    public function update(Request $request, Tenant $tenant, Customer $customer)
    {
        abort_unless($customer->tenant_id === $tenant->id, 404);
        $customer->update($this->validateCustomer($request));
        return back()->with('success', 'Customer updated.');
    }

    public function destroy(Tenant $tenant, Customer $customer)
    {
        abort_unless($customer->tenant_id === $tenant->id, 404);
        $customer->delete();
        return redirect()->route('tenant.customers.index', $tenant)->with('success', 'Customer deleted.');
    }

    // 34: full history - orders, invoices, payments, points, due
    public function show(Tenant $tenant, Customer $customer)
    {
        abort_unless($customer->tenant_id === $tenant->id, 404);

        return view('tenant.customers.show', [
            'tenant' => $tenant,
            'customer' => $customer,
            'orders' => $customer->orders()->latest()->take(15)->get(),
            'invoices' => $customer->invoices()->latest()->take(15)->get(),
            'payments' => $customer->payments()->latest()->take(10)->get(),
            'points' => $customer->loyaltyTransactions()->take(10)->get(),
            'due' => (float) $customer->invoices()->whereIn('status', ['unpaid', 'partial'])
                ->selectRaw('COALESCE(SUM(CASE WHEN total > paid_amount THEN total - paid_amount ELSE 0 END), 0) as due')
                ->value('due'),
        ]);
    }

    // 35: loyalty settings + manual earn/redeem
    public function loyalty(Tenant $tenant)
    {
        $settings = $tenant->settings['loyalty'] ?? ['earn_per_100' => 1, 'point_value' => 1];

        return view('tenant.customers.loyalty', [
            'tenant' => $tenant,
            'settings' => $settings,
            'top' => $tenant->customers()->orderByDesc('loyalty_points')->take(10)->get(),
            'recent' => \App\Models\LoyaltyTransaction::where('tenant_id', $tenant->id)
                ->with('customer')->latest()->take(10)->get(),
            // dropdown only needs these columns
            'customers' => $tenant->customers()->orderBy('name')
                ->get(['id', 'name', 'loyalty_points']),
        ]);
    }

    public function loyaltySettings(Request $request, Tenant $tenant)
    {
        $data = $request->validate([
            'earn_per_100' => 'required|numeric|min:0|max:100',
            'point_value' => 'required|numeric|min:0|max:100',
        ]);
        $settings = $tenant->settings ?? [];
        $settings['loyalty'] = $data;
        $tenant->update(['settings' => $settings]);

        return back()->with('success', 'Loyalty rules saved.');
    }

    public function loyaltyAdjust(Request $request, Tenant $tenant)
    {
        $data = $request->validate([
            'customer_id' => ['required', Rule::exists('customers', 'id')->where('tenant_id', $tenant->id)],
            'points' => 'required|integer|not_in:0',
            'reason' => 'nullable|string|max:100',
        ]);
        // mint cap: manual adjustments cannot create unlimited
        // points (they are money off future bills)
        if ($data['points'] > self::MAX_MANUAL_MINT) {
            return back()->with('error', 'You can add at most ' . self::MAX_MANUAL_MINT
                . ' points in one manual adjustment.');
        }

        $customer = DB::transaction(function () use ($tenant, $data, &$points) {
            $customer = $tenant->customers()->whereKey($data['customer_id'])
                ->lockForUpdate()->firstOrFail();

            // redeem can't take balance below zero; balance itself
            // is also capped so points cannot be stockpiled by minting
            $points = max($data['points'], -$customer->loyalty_points);
            if ($points > 0) {
                $points = min($points, max(0, self::MAX_BALANCE - (int) $customer->loyalty_points));
            }
            if ($points !== 0) {
                $customer->increment('loyalty_points', $points);
                $customer->loyaltyTransactions()->create([
                    'tenant_id' => $tenant->id,
                    'points' => $points,
                    'reason' => $data['reason'] ?? ($points > 0 ? 'Points earned' : 'Points redeemed'),
                ]);
            }
            return $customer;
        });

        return back()->with('success', abs($points) . ' points ' . ($points > 0 ? 'added to ' : 'redeemed for ') . $customer->name);
    }

    // 39: birthdays in next 30 days
    public function birthdays(Tenant $tenant)
    {
        $upcoming = $tenant->customers()->whereNotNull('birthday')
            ->get(['id', 'name', 'phone', 'birthday', 'group_name'])
            ->map(function ($c) {
                $next = $c->birthday->copy()->year(now()->year);
                if ($next->isPast() && !$next->isToday()) {
                    $next->addYear();
                }
                $c->next_birthday = $next;
                $c->days_left = now()->startOfDay()->diffInDays($next->startOfDay());
                return $c;
            })
            ->filter(fn ($c) => $c->days_left <= 30)
            ->sortBy('days_left')->values();

        return view('tenant.customers.birthdays', ['tenant' => $tenant, 'upcoming' => $upcoming]);
    }

    // 40: groups & tags overview
    public function groups(Tenant $tenant)
    {
        $groups = $tenant->customers()
            ->selectRaw('group_name, count(*) as customers, sum(total_spent) as spent, sum(loyalty_points) as points')
            ->groupBy('group_name')->get();

        return view('tenant.customers.groups', [
            'tenant' => $tenant,
            'groups' => $groups,
            'customers' => $tenant->customers()->orderBy('name')
                ->get(['id', 'name', 'group_name']),
        ]);
    }

    public function groupAssign(Request $request, Tenant $tenant)
    {
        $data = $request->validate([
            'customer_id' => ['required', Rule::exists('customers', 'id')->where('tenant_id', $tenant->id)],
            'group_name' => 'required|string|max:40',
            'tags' => 'nullable|string|max:120',
        ]);
        $tenant->customers()->findOrFail($data['customer_id'])
            ->update(['group_name' => $data['group_name'], 'tags' => $data['tags'] ?? null]);

        return back()->with('success', 'Customer moved to ' . $data['group_name'] . ' group.');
    }

    private function validateCustomer(Request $request): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:100',
            'address' => 'nullable|string|max:200',
            'birthday' => 'nullable|date',
            'group_name' => 'nullable|string|max:40',
            'tags' => 'nullable|string|max:120',
            'notes' => 'nullable|string|max:200',
        ]);
        $data['group_name'] = $data['group_name'] ?? 'Regular';
        return $data;
    }
}
