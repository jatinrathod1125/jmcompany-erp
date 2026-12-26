<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\OrderItem;
use App\Models\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

// Modules 55-60: reports + export.
// Every report shares one date-range filter (?from & ?to, default last 30 days).
class ReportController extends Controller
{
    private function range(Request $request): array
    {
        // strict Y-m-d only: loose parsing accepted garbage dates and
        // silently swapped a reversed range, hiding user mistakes
        $data = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $to = ! empty($data['to']) ? Carbon::createFromFormat('Y-m-d', $data['to']) : today();
        $from = ! empty($data['from']) ? Carbon::createFromFormat('Y-m-d', $data['from'])
            : $to->copy()->subDays(29);

        if ($from->gt($to)) {
            throw ValidationException::withMessages([
                'from' => 'From date must be on or before the to date.',
            ]);
        }
        if ($from->diffInDays($to) > 366) {
            throw ValidationException::withMessages([
                'from' => 'Report range cannot be more than 366 days.',
            ]);
        }

        return [$from->startOfDay(), $to->copy()->endOfDay()];
    }

    // Spreadsheet formula injection: a cell starting with = + - @
    // (or tab/CR, which Excel strips) can run as a formula when the
    // CSV is opened. Prefix such string cells with a single quote;
    // real numbers pass through untouched.
    private function csvCell($value)
    {
        if (is_string($value) && $value !== ''
            && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $value;
        }

        return $value;
    }

    private function orders(Tenant $tenant, $from, $to)
    {
        return $tenant->orders()
            ->whereNotIn('status', ['held', 'cancelled'])
            ->whereBetween('created_at', [$from, $to]);
    }

    // ---- 55: Sales report ----
    public function sales(Request $request, Tenant $tenant)
    {
        [$from, $to] = $this->range($request);
        $orders = $this->orders($tenant, $from, $to)->with('cashier')->latest()->get();

        // group in PHP so it works the same on sqlite and mysql
        $daily = $orders->groupBy(fn ($o) => $o->created_at->toDateString())
            ->map(fn ($day) => ['orders' => $day->count(), 'sales' => $day->sum('total'),
                'tax' => $day->sum('tax'), 'discount' => $day->sum('discount')])
            ->sortKeys();

        return view('tenant.reports.sales', [
            'tenant' => $tenant, 'from' => $from, 'to' => $to,
            'orders' => $orders->take(50), 'daily' => $daily,
            'totalSales' => $orders->sum('total'), 'totalOrders' => $orders->count(),
            'avgBill' => $orders->count() ? $orders->avg('total') : 0,
            'byType' => $orders->groupBy('type')->map->sum('total'),
            'byPayment' => $orders->groupBy(fn ($o) => $o->payment_method ?: 'cash')->map->sum('total'),
            'chartLabels' => $daily->keys()->map(fn ($d) => Carbon::parse($d)->format('d M'))->values(),
            'chartData' => $daily->pluck('sales')->values(),
        ]);
    }

    // ---- 56: Product report (top + slow movers) ----
    public function products(Request $request, Tenant $tenant)
    {
        [$from, $to] = $this->range($request);
        $items = OrderItem::whereHas('order', fn ($q) => $q
                ->where('tenant_id', $tenant->id)
                ->whereNotIn('status', ['held', 'cancelled'])
                ->whereBetween('created_at', [$from, $to]))
            ->with('product')->get();

        $rows = $items->groupBy('name')->map(function ($group) {
            $cost = (float) ($group->first()->product?->cost_price ?? 0);
            $qty = $group->sum('qty');
            return ['name' => $group->first()->name, 'qty' => $qty,
                'revenue' => $group->sum('total'), 'profit' => $group->sum('total') - $cost * $qty];
        })->sortByDesc('revenue')->values();

        $soldNames = $rows->pluck('name');
        $neverSold = $tenant->products()->whereNotIn('name', $soldNames)->get();

        return view('tenant.reports.products', [
            'tenant' => $tenant, 'from' => $from, 'to' => $to, 'rows' => $rows,
            'top' => $rows->take(5), 'slow' => $rows->reverse()->take(5)->values(),
            'neverSold' => $neverSold,
            'chartLabels' => $rows->take(8)->pluck('name'),
            'chartData' => $rows->take(8)->pluck('revenue'),
        ]);
    }

    // ---- 57: GST report (CGST / SGST split) ----
    public function gst(Request $request, Tenant $tenant)
    {
        [$from, $to] = $this->range($request);
        $invoices = $tenant->invoices()->whereBetween('created_at', [$from, $to])->latest()->get();
        $orders = $this->orders($tenant, $from, $to)->get();

        $taxable = $invoices->sum('subtotal') - $invoices->sum('discount');
        $gst = $invoices->sum('tax');

        // rate-wise breakup from invoice item rows
        $rates = collect();
        foreach ($invoices as $invoice) {
            foreach ($invoice->items ?? [] as $item) {
                $rate = (string) ($item['tax_percent'] ?? $tenant->tax_percent ?? 0);
                $base = ($item['qty'] ?? 1) * ($item['price'] ?? 0);
                $row = $rates->get($rate, ['taxable' => 0, 'tax' => 0]);
                $row['taxable'] += $base;
                $row['tax'] += $base * (float) $rate / 100;
                $rates->put($rate, $row);
            }
        }

        return view('tenant.reports.gst', [
            'tenant' => $tenant, 'from' => $from, 'to' => $to,
            'invoices' => $invoices, 'rates' => $rates->sortKeys(),
            'taxable' => $taxable, 'gst' => $gst,
            'cgst' => $gst / 2, 'sgst' => $gst / 2,
            'posTax' => $orders->sum('tax'), 'posSales' => $orders->sum('total'),
        ]);
    }

    // ---- 58: Profit / Loss ----
    public function profitLoss(Request $request, Tenant $tenant)
    {
        [$from, $to] = $this->range($request);
        $orders = $this->orders($tenant, $from, $to)->with('items.product')->get();

        $revenue = $orders->sum('subtotal') - $orders->sum('discount');
        // COGS from product cost price, fallback 60% of selling price
        $cogs = $orders->flatMap->items->sum(function ($item) {
            $cost = (float) ($item->product?->cost_price ?? 0);
            return ($cost > 0 ? $cost : $item->price * 0.6) * $item->qty;
        });

        $payroll = $tenant->payrolls()
            ->whereBetween('created_at', [$from, $to])->sum('net_salary');
        $wastage = $tenant->wastageLogs()
            ->whereBetween('created_at', [$from, $to])->sum('cost_loss');
        $purchases = $tenant->purchaseOrders()->where('status', 'received')
            ->whereBetween('created_at', [$from, $to])->sum('total');
        $refunds = $tenant->creditNotes()
            ->whereBetween('created_at', [$from, $to])->sum('amount');

        $gross = $revenue - $cogs;
        $expenses = $payroll + $wastage + $refunds;
        $net = $gross - $expenses;

        // month-wise revenue vs cost for the chart
        $monthly = $orders->groupBy(fn ($o) => $o->created_at->format('M Y'))
            ->map(fn ($month) => $month->sum('total'));

        return view('tenant.reports.profit-loss', [
            'tenant' => $tenant, 'from' => $from, 'to' => $to,
            'revenue' => $revenue, 'cogs' => $cogs, 'gross' => $gross,
            'payroll' => $payroll, 'wastage' => $wastage, 'purchases' => $purchases,
            'refunds' => $refunds, 'expenses' => $expenses, 'net' => $net,
            'margin' => $revenue > 0 ? $net / $revenue * 100 : 0,
            'chartLabels' => $monthly->keys()->values(),
            'chartData' => $monthly->values(),
        ]);
    }

    // ---- 59: Staff report ----
    public function staff(Request $request, Tenant $tenant)
    {
        [$from, $to] = $this->range($request);
        $orders = $this->orders($tenant, $from, $to)->get();

        $rows = $tenant->users()->get()->map(function ($user) use ($tenant, $orders, $from, $to) {
            $mine = $orders->where('user_id', $user->id);
            return [
                'user' => $user,
                'orders' => $mine->count(),
                'sales' => $mine->sum('total'),
                'avgBill' => $mine->count() ? $mine->avg('total') : 0,
                'present' => $tenant->attendances()->where('user_id', $user->id)
                    ->where('status', 'present')
                    ->whereBetween('date', [$from->toDateString(), $to->toDateString()])->count(),
                'salary' => $user->monthly_salary ?? 0,
            ];
        })->sortByDesc('sales')->values();

        return view('tenant.reports.staff', [
            'tenant' => $tenant, 'from' => $from, 'to' => $to, 'rows' => $rows,
            'chartLabels' => $rows->map(fn ($r) => $r['user']->name),
            'chartData' => $rows->pluck('sales'),
        ]);
    }

    // ---- 60: Export page + CSV download + print ----
    public function export(Request $request, Tenant $tenant)
    {
        [$from, $to] = $this->range($request);
        return view('tenant.reports.export', [
            'tenant' => $tenant, 'from' => $from, 'to' => $to,
            'counts' => [
                'sales' => $this->orders($tenant, $from, $to)->count(),
                'invoices' => $tenant->invoices()->whereBetween('created_at', [$from, $to])->count(),
                'products' => $tenant->products()->count(),
                'customers' => $tenant->customers()->count(),
            ],
        ]);
    }

    public function exportCsv(Request $request, Tenant $tenant, string $type)
    {
        [$from, $to] = $this->range($request);
        [$headings, $rows] = match ($type) {
            'sales' => [
                ['Order No', 'Date', 'Type', 'Customer', 'Subtotal', 'Discount', 'Tax', 'Total', 'Payment', 'Status'],
                $this->orders($tenant, $from, $to)->latest()->get()->map(fn ($o) => [
                    $o->order_no, $o->created_at->format('Y-m-d H:i'), $o->type, $o->customer_name,
                    $o->subtotal, $o->discount, $o->tax, $o->total, $o->payment_method, $o->status]),
            ],
            'invoices' => [
                ['Invoice No', 'Date', 'Customer', 'Phone', 'Subtotal', 'Discount', 'Tax', 'Total', 'Paid', 'Status'],
                $tenant->invoices()->whereBetween('created_at', [$from, $to])->latest()->get()
                    ->map(fn ($i) => [$i->invoice_no, $i->created_at->format('Y-m-d'), $i->customer_name,
                        $i->customer_phone, $i->subtotal, $i->discount, $i->tax, $i->total, $i->paid_amount, $i->status]),
            ],
            'products' => [
                ['Product', 'Category', 'Price', 'Cost', 'Tax %', 'Stock', 'Unit'],
                $tenant->products()->with('category')->get()->map(fn ($p) => [
                    $p->name, $p->category?->name, $p->price, $p->cost_price, $p->tax_percent, $p->stock_qty, $p->unit]),
            ],
            'customers' => [
                ['Name', 'Phone', 'Email', 'Group', 'Points', 'Orders', 'Spent', 'Birthday'],
                $tenant->customers()->get()->map(fn ($c) => [
                    $c->name, $c->phone, $c->email, $c->group_name, $c->loyalty_points,
                    $c->total_orders, $c->total_spent, $c->birthday?->format('Y-m-d')]),
            ],
            default => abort(404),
        };

        $tenant->logActivity('export', ucfirst($type) . ' CSV exported');

        return response()->streamDownload(function () use ($headings, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM so Excel opens ₹ properly
            fputcsv($out, array_map(fn ($c) => $this->csvCell($c), $headings));
            foreach ($rows as $row) {
                fputcsv($out, array_map(fn ($c) => $this->csvCell($c), $row));
            }
            fclose($out);
        }, "{$tenant->slug}-{$type}.csv", ['Content-Type' => 'text/csv']);
    }

    public function exportPrint(Request $request, Tenant $tenant)
    {
        [$from, $to] = $this->range($request);
        $orders = $this->orders($tenant, $from, $to)->latest()->get();
        return view('tenant.reports.print', [
            'tenant' => $tenant, 'from' => $from, 'to' => $to, 'orders' => $orders,
            'totalSales' => $orders->sum('total'), 'totalTax' => $orders->sum('tax'),
        ]);
    }
}
