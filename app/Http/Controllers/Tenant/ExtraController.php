<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\AppNotification;
use App\Models\Tenant;
use App\Support\Permissions;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

// Modules 61-64: analytics, notifications, activity log, backup.
class ExtraController extends Controller
{
    // ---- 61: Analytics dashboard ----
    public function analytics(Tenant $tenant)
    {
        $orders = $tenant->orders()->whereNotIn('status', ['held', 'cancelled'])
            ->where('created_at', '>=', now()->subDays(29)->startOfDay())
            ->with('items.product.category')->get();
        $prev = $tenant->orders()->whereNotIn('status', ['held', 'cancelled'])
            ->whereBetween('created_at', [now()->subDays(59)->startOfDay(), now()->subDays(30)->endOfDay()]);

        $daily = $orders->groupBy(fn ($o) => $o->created_at->toDateString())
            ->map(fn ($day) => $day->sum('total'))->sortKeys();

        $byCategory = $orders->flatMap->items
            ->groupBy(fn ($i) => $i->product?->category?->name ?? 'Other')
            ->map(fn ($g) => $g->sum('total'))->sortDesc();

        $byHour = $orders->groupBy(fn ($o) => $o->created_at->format('H'))
            ->map(fn ($g) => $g->count())->sortKeys();

        $sales = $orders->sum('total');
        $prevSales = $prev->sum('total');

        return view('tenant.extra.analytics', [
            'tenant' => $tenant,
            'sales' => $sales, 'orderCount' => $orders->count(),
            'avgBill' => $orders->count() ? $orders->avg('total') : 0,
            'growth' => $prevSales > 0 ? ($sales - $prevSales) / $prevSales * 100 : 100,
            'repeatCustomers' => $orders->whereNotNull('customer_id')
                ->groupBy('customer_id')->filter(fn ($g) => $g->count() > 1)->count(),
            'dailyLabels' => $daily->keys()->map(fn ($d) => Carbon::parse($d)->format('d M'))->values(),
            'dailyData' => $daily->values(),
            'catLabels' => $byCategory->keys()->values(), 'catData' => $byCategory->values(),
            'payLabels' => $orders->groupBy(fn ($o) => ucfirst($o->payment_method ?: 'cash'))->keys()->values(),
            'payData' => $orders->groupBy(fn ($o) => ucfirst($o->payment_method ?: 'cash'))->map->sum('total')->values(),
            'typeLabels' => $orders->groupBy(fn ($o) => ucfirst(str_replace('_', ' ', $o->type)))->keys()->values(),
            'typeData' => $orders->groupBy(fn ($o) => ucfirst(str_replace('_', ' ', $o->type)))->map->count()->values(),
            'hourLabels' => $byHour->keys()->map(fn ($h) => $h . ':00')->values(),
            'hourData' => $byHour->values(),
            'topCustomers' => $tenant->customers()->orderByDesc('total_spent')->take(5)->get(),
            'topProducts' => $orders->flatMap->items->groupBy('name')
                ->map(fn ($g) => ['qty' => $g->sum('qty'), 'revenue' => $g->sum('total')])
                ->sortByDesc('revenue')->take(5),
        ]);
    }

    // ---- 62: Notifications centre ----
    // Notifications are generated fresh from live conditions on every
    // visit; app_notifications only remembers read state.
    public function notifications(Tenant $tenant)
    {
        $this->generate($tenant);
        return view('tenant.extra.notifications', [
            'tenant' => $tenant,
            'items' => $tenant->appNotifications()->latest()->paginate(25),
            'unread' => $tenant->appNotifications()->whereNull('read_at')->count(),
        ]);
    }

    public function markRead(Tenant $tenant, AppNotification $notification)
    {
        abort_unless($notification->tenant_id === $tenant->id, 404);
        $notification->update(['read_at' => now()]);
        return back();
    }

    public function markAllRead(Tenant $tenant)
    {
        $tenant->appNotifications()->whereNull('read_at')->update(['read_at' => now()]);
        return back()->with('success', 'All notifications marked read.');
    }

    private function generate(Tenant $tenant): void
    {
        $push = function (string $type, string $key, string $title, ?string $message, string $route) use ($tenant) {
            AppNotification::firstOrCreate(
                ['tenant_id' => $tenant->id, 'ref_key' => $key],
                ['type' => $type, 'title' => $title, 'message' => $message,
                 'url' => route($route, $tenant)]
            );
        };

        foreach ($tenant->products()->whereNotNull('stock_qty')
            ->whereColumn('stock_qty', '<=', 'low_stock_alert')
            ->get(['id', 'name', 'stock_qty', 'unit']) as $p) {
            $push('low_stock', "low_stock:{$p->id}", "Low stock: {$p->name}",
                "Only {$p->stock_qty} {$p->unit} left — reorder soon", 'tenant.low-stock');
        }
        foreach ($tenant->invoices()->whereIn('status', ['unpaid', 'partial'])
            ->get(['id', 'customer_name', 'invoice_no', 'total', 'paid_amount', 'due_date']) as $i) {
            $overdue = $i->due_date && $i->due_date->isPast();
            $push('due', "due:{$i->id}", ($overdue ? 'Overdue due' : 'Due pending') . ": {$i->customer_name}",
                '₹' . number_format($i->dueAmount()) . ' pending on ' . $i->invoice_no, 'tenant.dues');
        }
        foreach ($tenant->customers()->whereNotNull('birthday')->get(['id', 'name', 'birthday']) as $c) {
            $next = $c->birthday->copy()->year(now()->year);
            if ($next->isPast() && ! $next->isToday()) {
                $next->addYear();
            }
            if (now()->diffInDays($next, false) <= 7) {
                $push('birthday', "birthday:{$c->id}:{$next->year}",
                    "Birthday: {$c->name}", 'On ' . $next->format('d M') . ' — send a wish + offer', 'tenant.birthdays');
            }
        }
        foreach ($tenant->feedbacks()->where('is_read', false)->latest()->take(10)->get() as $f) {
            $push('feedback', "feedback:{$f->id}",
                ($f->rating <= 2 ? 'Low rating' : 'New feedback') . " from {$f->name}",
                $f->rating . '/5 — ' . str($f->message)->limit(80), 'tenant.feedback');
        }
    }

    // ---- 63: Activity log ----
    public function activity(Request $request, Tenant $tenant)
    {
        $logs = $tenant->activityLogs()->with('user')
            ->when($request->filled('action'), fn ($q) => $q->where('action', $request->action))
            ->when($request->filled('search'), fn ($q) => $q
                ->where('description', 'like', '%' . $request->search . '%'))
            ->paginate(25)->withQueryString();

        return view('tenant.extra.activity', [
            'tenant' => $tenant, 'logs' => $logs,
            'actions' => $tenant->activityLogs()->distinct()->pluck('action'),
        ]);
    }

    // ---- 64: Backup / export data ----
    // Owner-only: route carries permission:backup.manage (manager is
    // excluded in App\Support\Permissions) and both methods re-check
    // here so a future route change cannot widen access silently.
    private function guardBackup(): void
    {
        $user = auth()->user();
        abort_unless($user && ($user->is_super_admin
            || Permissions::can($user->role, 'backup.manage')), 403);
    }

    public function backup(Tenant $tenant)
    {
        $this->guardBackup();
        return view('tenant.extra.backup', [
            'tenant' => $tenant,
            'counts' => [
                'products' => $tenant->products()->count(),
                'customers' => $tenant->customers()->count(),
                'orders' => $tenant->orders()->count(),
                'invoices' => $tenant->invoices()->count(),
                'suppliers' => $tenant->suppliers()->count(),
                'staff' => $tenant->users()->count(),
            ],
        ]);
    }

    public function backupJson(Tenant $tenant)
    {
        $this->guardBackup();
        $data = [
            'exported_at' => now()->toIso8601String(),
            'business' => $tenant->only(['name', 'slug', 'business_type', 'email', 'phone', 'address', 'city', 'gst_number']),
            'categories' => $tenant->categories()->get()->toArray(),
            'products' => $tenant->products()->get()->toArray(),
            'customers' => $tenant->customers()->get()->toArray(),
            'orders' => $tenant->orders()->with('items')->get()->toArray(),
            'invoices' => $tenant->invoices()->get()->toArray(),
            'suppliers' => $tenant->suppliers()->get()->toArray(),
            'staff' => $tenant->users()->get(['name', 'email', 'role', 'phone'])->toArray(),
        ];
        $tenant->logActivity('backup', 'Full JSON backup downloaded');

        return response()->streamDownload(
            fn () => print(json_encode($data, JSON_PRETTY_PRINT)),
            "{$tenant->slug}-backup-" . now()->format('Y-m-d') . '.json',
            ['Content-Type' => 'application/json']
        );
    }
}
