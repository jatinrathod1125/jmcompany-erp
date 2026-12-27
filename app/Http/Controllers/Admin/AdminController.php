<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Announcement;
use App\Models\AppNotification;
use App\Models\AuditLog;
use App\Models\Lead;
use App\Models\Plan;
use App\Models\PlatformCoupon;
use App\Models\PlatformSetting;
use App\Models\SubscriptionPayment;
use App\Models\SupportNote;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AdminController extends Controller
{
    public function dashboard()
    {
        $tenants = Tenant::with(['plan', 'owner'])->withCount('users')->latest()->get();
        $plans = Plan::withCount('tenants')->orderBy('price')->get();

        // tenant growth for the chart: cumulative signups, last
        // 14 days - one grouped query instead of a COUNT per day
        $signupsByDay = Tenant::where('created_at', '>=', now()->subDays(13)->startOfDay())
            ->selectRaw('DATE(created_at) as day, COUNT(*) as signups')
            ->groupByRaw('DATE(created_at)')->get()
            ->mapWithKeys(fn ($row) => [substr((string) $row->day, 0, 10) => (int) $row->signups]);
        $running = Tenant::where('created_at', '<', now()->subDays(13)->startOfDay())->count();
        $growthLabels = [];
        $growthData = [];
        for ($i = 13; $i >= 0; $i--) {
            $day = now()->subDays($i);
            $running += $signupsByDay->get($day->toDateString(), 0);
            $growthLabels[] = $day->format('d M');
            $growthData[] = $running;
        }

        return view('admin.dashboard', [
            'tenants' => $tenants,
            'plans' => $plans,
            'totalTenants' => $tenants->count(),
            'activeTenants' => $tenants->where('status', 'active')->count(),
            'suspendedTenants' => $tenants->where('status', 'suspended')->count(),
            'totalUsers' => User::where('is_super_admin', false)->count(),
            'newThisWeek' => Tenant::where('created_at', '>=', now()->subDays(7))->count(),
            'monthlyRevenue' => $tenants->where('status', 'active')
                ->sum(fn ($tenant) => $tenant->plan?->price ?? 0),
            'growthLabels' => $growthLabels,
            'growthData' => $growthData,
            'planLabels' => $plans->pluck('name'),
            'planData' => $plans->pluck('tenants_count'),
            'recentSignups' => $tenants->take(5),
            'recentActivities' => ActivityLog::with(['tenant', 'user'])
                ->latest()->take(10)->get(),
        ]);
    }

    public function toggleStatus(Tenant $tenant)
    {
        $tenant->update([
            'status' => $tenant->isSuspended() ? 'active' : 'suspended',
        ]);
        $tenant->logActivity('admin', "Tenant marked {$tenant->status} by super admin");
        AuditLog::record('tenant.' . $tenant->status, "{$tenant->name} marked {$tenant->status}", $tenant);

        return back()->with('success', "{$tenant->name} is now {$tenant->status}.");
    }

    // ---------- 4. tenant detail ----------
    public function tenants(Request $request)
    {
        $tenants = Tenant::with(['plan', 'owner'])->withCount(['users', 'products', 'orders'])
            ->when($request->q, fn ($q, $v) => $q->where(fn ($x) => $x
                ->where('name', 'like', "%$v%")->orWhere('slug', 'like', "%$v%")
                ->orWhere('city', 'like', "%$v%")))
            ->when($request->status, fn ($q, $v) => $q->where('status', $v))
            ->when($request->plan, fn ($q, $v) => $q->whereHas('plan', fn ($p) => $p->where('slug', $v)))
            ->latest()->paginate(20)->withQueryString();

        return view('admin.tenants', ['tenants' => $tenants, 'plans' => Plan::orderBy('price')->get()]);
    }

    public function tenantShow(Tenant $tenant)
    {
        $tenant->load(['plan', 'owner', 'users']);
        return view('admin.tenant-show', [
            'tenant' => $tenant,
            'usage' => [
                'users' => $tenant->users()->count(),
                'products' => $tenant->products()->count(),
                'customers' => $tenant->customers()->count(),
                'orders' => $tenant->orders()->count(),
                'orders_30d' => $tenant->orders()->where('created_at', '>=', now()->subDays(30))->count(),
                'sales_30d' => (float) $tenant->orders()->where('created_at', '>=', now()->subDays(30))->sum('total'),
                'invoices' => $tenant->invoices()->count(),
            ],
            'lastLogin' => $tenant->users()->max('last_login_at'),
            'recentOrders' => $tenant->orders()->latest()->take(8)->get(),
            'payments' => $tenant->subscriptionPayments()->with('plan')->take(8)->get(),
            'notes' => $tenant->supportNotes()->with('author')->get(),
            'activities' => $tenant->activityLogs()->with('user')->take(10)->get(),
            'plans' => Plan::orderBy('price')->get(),
        ]);
    }

    public function tenantNote(Request $request, Tenant $tenant)
    {
        $data = $request->validate(['body' => ['required', 'string', 'max:2000']]);
        SupportNote::create(['tenant_id' => $tenant->id, 'author_id' => auth()->id(), 'body' => $data['body']]);
        AuditLog::record('tenant.note', "Support note added for {$tenant->name}", $tenant);
        return back()->with('success', 'Support note saved.');
    }

    public function tenantPlan(Request $request, Tenant $tenant)
    {
        $plan = Plan::findOrFail($request->validate(['plan_id' => ['required', 'exists:plans,id']])['plan_id']);
        $tenant->update(['plan_id' => $plan->id]);
        AuditLog::record('tenant.plan', "{$tenant->name} moved to {$plan->name} by super admin", $tenant);
        return back()->with('success', "{$tenant->name} is now on {$plan->name}.");
    }

    // ---------- 1. impersonate ----------
    public function impersonate(Tenant $tenant)
    {
        $owner = $tenant->owner;
        abort_unless($owner, 422, 'This tenant has no owner user.');
        $admin = auth()->user();
        AuditLog::record('impersonate.start', "Super admin entered {$tenant->name} as owner", $tenant,
            ['admin_id' => $admin->id, 'owner_id' => $owner->id]);
        session(['impersonator_id' => $admin->id, 'impersonated_tenant' => $tenant->name]);
        Auth::login($owner);
        request()->session()->regenerate();
        // regenerate() keeps session data; re-put flags to be safe
        session(['impersonator_id' => $admin->id, 'impersonated_tenant' => $tenant->name]);
        return redirect()->route('tenant.dashboard', $tenant)
            ->with('success', "You are viewing {$tenant->name} as its owner.");
    }

    public function stopImpersonate()
    {
        $adminId = session('impersonator_id');
        abort_unless($adminId, 403);
        $admin = User::where('is_super_admin', true)->findOrFail($adminId);
        $tenantName = session('impersonated_tenant');
        Auth::login($admin);
        request()->session()->regenerate();
        session()->forget(['impersonator_id', 'impersonated_tenant']);
        AuditLog::record('impersonate.stop', "Super admin exited impersonation of {$tenantName}");
        return redirect()->route('admin.dashboard')->with('success', 'Back to super admin.');
    }

    // ---------- 2. billing ----------
    public function billing(Request $request)
    {
        $payments = SubscriptionPayment::with(['tenant', 'plan'])
            ->when($request->status, fn ($q, $v) => $q->where('status', $v))
            ->when($request->q, fn ($q, $v) => $q->where(fn ($x) => $x
                ->where('reference', 'like', "%$v%")
                ->orWhereHas('tenant', fn ($t) => $t->where('name', 'like', "%$v%"))))
            ->latest()->paginate(25)->withQueryString();

        return view('admin.billing', [
            'payments' => $payments,
            'collected' => (float) SubscriptionPayment::where('status', 'paid')->sum('amount'),
            'collectedMonth' => (float) SubscriptionPayment::where('status', 'paid')
                ->where('paid_at', '>=', now()->startOfMonth())->sum('amount'),
            'failed' => SubscriptionPayment::where('status', 'failed')->count(),
            'refunded' => (float) SubscriptionPayment::where('status', 'refunded')->sum('amount'),
            'trialsEnding' => Tenant::with('plan')->whereNotNull('trial_ends_at')
                ->whereBetween('trial_ends_at', [now()->subDays(7), now()->addDays(14)])
                ->orderBy('trial_ends_at')->get(),
        ]);
    }

    public function billingRecord(Request $request)
    {
        $data = $request->validate([
            'tenant_id' => ['required', 'exists:tenants,id'],
            'amount' => ['required', 'numeric', 'min:0'],
            'status' => ['required', 'in:paid,failed,pending'],
            'method' => ['required', 'in:demo,upi,card,manual'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);
        $tenant = Tenant::findOrFail($data['tenant_id']);
        $payment = SubscriptionPayment::create($data + [
            'plan_id' => $tenant->plan_id,
            'reference' => strtoupper($data['method']) . '-' . strtoupper(Str::random(10)),
            'period_start' => now()->toDateString(),
            'period_end' => now()->addMonth()->toDateString(),
            'paid_at' => $data['status'] === 'paid' ? now() : null,
        ]);
        AuditLog::record('billing.record', "Billing {$payment->status} ₹{$payment->amount} for {$tenant->name}", $tenant);
        return back()->with('success', 'Billing record saved.');
    }

    public function billingRefund(SubscriptionPayment $payment)
    {
        abort_unless($payment->status === 'paid', 422, 'Only paid payments can be refunded.');
        $payment->update(['status' => 'refunded', 'refunded_at' => now()]);
        AuditLog::record('billing.refund', "Refunded ₹{$payment->amount} ({$payment->reference})", $payment->tenant);
        return back()->with('success', 'Marked as refunded.');
    }

    public function billingInvoice(SubscriptionPayment $payment)
    {
        return view('admin.billing-invoice', ['payment' => $payment->load(['tenant', 'plan'])]);
    }

    // ---------- 3. plans ----------
    public function plans()
    {
        return view('admin.plans', [
            'plans' => Plan::withCount('tenants')->orderBy('price')->get(),
            'featureKeys' => Plan::FEATURE_KEYS,
        ]);
    }

    public function planUpdate(Request $request, Plan $plan)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'price' => ['required', 'integer', 'min:0', 'max:100000'],
            'max_users' => ['required', 'integer', 'min:1', 'max:10000'],
            'max_products' => ['required', 'integer', 'min:1', 'max:1000000'],
            'features' => ['nullable', 'string', 'max:2000'],
            'feature_flags' => ['nullable', 'array'],
            'feature_flags.*' => ['in:' . implode(',', array_keys(Plan::FEATURE_KEYS))],
            'is_active' => ['nullable', 'boolean'],
        ]);
        $plan->update([
            'name' => $data['name'], 'price' => $data['price'],
            'max_users' => $data['max_users'], 'max_products' => $data['max_products'],
            'features' => collect(preg_split('/\r?\n/', $data['features'] ?? ''))->map(fn ($f) => trim($f))->filter()->values()->all(),
            'feature_flags' => array_values($data['feature_flags'] ?? []),
            'is_active' => $request->boolean('is_active'),
        ]);
        AuditLog::record('plan.update', "Plan {$plan->name} updated (₹{$plan->price})");
        return back()->with('success', "{$plan->name} plan updated.");
    }

    // ---------- 5. announcements ----------
    public function announcements()
    {
        return view('admin.announcements', [
            'announcements' => Announcement::with('creator')->latest()->paginate(20),
            'plans' => Plan::orderBy('price')->get(),
            'tenants' => Tenant::orderBy('name')->get(['id', 'name', 'slug']),
        ]);
    }

    public function announcementStore(Request $request)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'body' => ['required', 'string', 'max:2000'],
            'audience' => ['required', 'in:all,plan,business_type,tenant'],
            'audience_value' => ['nullable', 'string', 'max:80'],
            'ends_at' => ['nullable', 'date'],
        ]);
        if ($data['audience'] !== 'all' && empty($data['audience_value'])) {
            return back()->withInput()->with('error', 'Choose who this announcement is for.');
        }
        $announcement = Announcement::create($data + [
            'created_by' => auth()->id(), 'starts_at' => now(), 'is_active' => true,
        ]);
        // fan out into tenant notifications so the bell lights up too
        $targets = Tenant::with('plan')->where('status', 'active')->get()
            ->filter(fn ($t) => $announcement->matches($t));
        foreach ($targets as $tenant) {
            AppNotification::updateOrCreate(
                ['tenant_id' => $tenant->id, 'ref_key' => 'announcement:' . $announcement->id],
                ['type' => 'announcement', 'title' => $announcement->title,
                 'message' => Str::limit($announcement->body, 180),
                 'url' => route('tenant.dashboard', $tenant), 'read_at' => null]
            );
        }
        AuditLog::record('announcement.create', "Announcement '{$announcement->title}' to {$targets->count()} tenants");
        return back()->with('success', "Announcement sent to {$targets->count()} tenant(s).");
    }

    public function announcementToggle(Announcement $announcement)
    {
        $announcement->update(['is_active' => ! $announcement->is_active]);
        AuditLog::record('announcement.toggle', "Announcement '{$announcement->title}' " . ($announcement->is_active ? 'activated' : 'deactivated'));
        return back()->with('success', 'Announcement updated.');
    }

    // ---------- 6. audit / system / settings ----------
    public function audit(Request $request)
    {
        return view('admin.audit', [
            'logs' => AuditLog::with(['actor', 'tenant'])
                ->when($request->q, fn ($q, $v) => $q->where(fn ($x) => $x
                    ->where('action', 'like', "%$v%")->orWhere('description', 'like', "%$v%")))
                ->latest()->paginate(30)->withQueryString(),
            'activities' => ActivityLog::with(['tenant', 'user'])->latest()->take(15)->get(),
        ]);
    }

    public function system()
    {
        $dbOk = false; $dbDriver = config('database.default');
        try { DB::select('select 1'); $dbOk = true; } catch (\Throwable) {}
        $cacheOk = false;
        try { Cache::put('jm.health', 1, 10); $cacheOk = Cache::get('jm.health') === 1; } catch (\Throwable) {}
        $storageOk = false;
        try { Storage::disk('public')->put('health.txt', 'ok'); $storageOk = Storage::disk('public')->exists('health.txt'); } catch (\Throwable) {}

        return view('admin.system', [
            'health' => [
                'Database (' . $dbDriver . ')' => $dbOk,
                'Cache (' . config('cache.default') . ')' => $cacheOk,
                'Storage (public disk)' => $storageOk,
                'Queue (' . config('queue.default') . ')' => true,
            ],
            'versions' => [
                'PHP' => PHP_VERSION,
                'Laravel' => app()->version(),
                'Environment' => app()->environment(),
                'Demo seed' => filter_var(env('SEED_DEMO'), FILTER_VALIDATE_BOOLEAN) ? 'on' : 'off',
                'Gemini AI import' => env('GEMINI_API_KEY') ? 'configured' : 'not configured',
            ],
            'counts' => [
                'Tenants' => Tenant::count(), 'Users' => User::count(),
                'Products' => DB::table('products')->count(),
                'Orders' => DB::table('orders')->count(),
                'Billing records' => SubscriptionPayment::count(),
                'Audit entries' => AuditLog::count(),
            ],
            'settings' => [
                'maintenance_mode' => PlatformSetting::maintenanceMode(),
                'support_email' => PlatformSetting::get('support_email', 'support@jmcompany.in'),
                'platform_name' => PlatformSetting::get('platform_name', 'JM Company'),
            ],
            'backupInfo' => 'Database is Neon Postgres (permanent). Tenant-level JSON/CSV export lives in each workspace under Backup / Export. '
                . 'Take a Neon branch/snapshot before big migrations.',
        ]);
    }

    public function settingsUpdate(Request $request)
    {
        $data = $request->validate([
            'support_email' => ['required', 'email', 'max:120'],
            'platform_name' => ['required', 'string', 'max:80'],
            'maintenance_mode' => ['nullable', 'boolean'],
        ]);
        PlatformSetting::put('support_email', $data['support_email']);
        PlatformSetting::put('platform_name', $data['platform_name']);
        PlatformSetting::put('maintenance_mode', $request->boolean('maintenance_mode'));
        AuditLog::record('platform.settings', 'Platform settings updated'
            . ($request->boolean('maintenance_mode') ? ' (maintenance ON)' : ''));
        return back()->with('success', 'Platform settings saved.');
    }

    // ---------- 7. leads + platform coupons ----------
    public function leads(Request $request)
    {
        return view('admin.leads', [
            'leads' => Lead::when($request->status, fn ($q, $v) => $q->where('status', $v))
                ->latest()->paginate(25)->withQueryString(),
            'counts' => Lead::selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status'),
        ]);
    }

    public function leadStatus(Request $request, Lead $lead)
    {
        $lead->update($request->validate(['status' => ['required', 'in:' . implode(',', Lead::STATUSES)]]));
        AuditLog::record('lead.status', "Lead {$lead->name} -> {$lead->status}");
        return back()->with('success', 'Lead updated.');
    }

    public function coupons()
    {
        return view('admin.coupons', [
            'coupons' => PlatformCoupon::latest()->paginate(25),
            'plans' => Plan::orderBy('price')->get(),
        ]);
    }

    public function couponStore(Request $request)
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:40', 'unique:platform_coupons,code'],
            'type' => ['required', 'in:percent,flat'],
            'value' => ['required', 'numeric', 'min:1', 'max:100000'],
            'plan_slug' => ['nullable', 'exists:plans,slug'],
            'max_uses' => ['nullable', 'integer', 'min:1'],
            'expires_at' => ['nullable', 'date'],
        ]);
        $data['code'] = strtoupper(trim($data['code']));
        PlatformCoupon::create($data + ['is_active' => true]);
        AuditLog::record('coupon.create', "Platform coupon {$data['code']} created");
        return back()->with('success', 'Coupon created.');
    }

    public function couponToggle(PlatformCoupon $coupon)
    {
        $coupon->update(['is_active' => ! $coupon->is_active]);
        AuditLog::record('coupon.toggle', "Coupon {$coupon->code} " . ($coupon->is_active ? 'activated' : 'deactivated'));
        return back()->with('success', 'Coupon updated.');
    }

}
