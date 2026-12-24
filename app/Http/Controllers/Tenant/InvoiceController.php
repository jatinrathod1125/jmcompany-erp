<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\Tenant;
use Illuminate\Http\Request;

// Modules 27-32: invoices, designer, GST print, thermal, refunds, dues
class InvoiceController extends Controller
{
    // 27: list - invoices + POS orders that can become invoices
    public function index(Tenant $tenant)
    {
        return view('tenant.invoices.index', [
            'tenant' => $tenant,
            'invoices' => $tenant->invoices()->with('customer')->latest()->paginate(20),
            'orders' => $tenant->orders()->whereNotIn('status', ['held', 'cancelled'])
                ->doesntHave('invoice')->latest()->take(10)->get(),
            'stats' => [
                'total' => $tenant->invoices()->sum('total'),
                'paid' => $tenant->invoices()->sum('paid_amount'),
                'due' => $tenant->invoices()->whereIn('status', ['unpaid', 'partial'])->get()->sum(fn ($i) => $i->dueAmount()),
                'count' => $tenant->invoices()->count(),
            ],
        ]);
    }

    // make invoice from a POS order in one click
    public function fromOrder(Tenant $tenant, Order $order)
    {
        abort_unless($order->tenant_id === $tenant->id, 404);
        $invoice = $this->invoiceFromOrder($tenant, $order);

        return redirect()->route('tenant.invoices.print', [$tenant, $invoice])
            ->with('success', 'Invoice ' . $invoice->invoice_no . ' created.');
    }

    public function create(Tenant $tenant)
    {
        return view('tenant.invoices.create', [
            'tenant' => $tenant,
            'customers' => $tenant->customers()->orderBy('name')->get(),
            'products' => $tenant->products()->where('is_available', true)->orderBy('name')->get(),
        ]);
    }

    // manual invoice with item rows, totals recalculated on server
    public function store(Request $request, Tenant $tenant)
    {
        $data = $request->validate([
            'customer_id' => 'nullable|integer',
            'customer_name' => 'nullable|string|max:100',
            'customer_phone' => 'nullable|string|max:20',
            'customer_gst' => 'nullable|string|max:20',
            'discount' => 'nullable|numeric|min:0',
            'paid_amount' => 'nullable|numeric|min:0',
            'due_date' => 'nullable|date',
            'notes' => 'nullable|string|max:200',
            'items' => 'required|array|min:1',
            'items.*.name' => 'required|string|max:120',
            'items.*.qty' => 'required|numeric|min:1',
            'items.*.price' => 'required|numeric|min:0',
            'items.*.tax_percent' => 'nullable|numeric|min:0|max:28',
        ]);

        $items = collect($data['items'])->map(function ($i) {
            $line = $i['qty'] * $i['price'];
            return $i + ['tax_percent' => $i['tax_percent'] ?? 5, 'total' => round($line, 2)];
        });
        $subtotal = $items->sum('total');
        $tax = $items->sum(fn ($i) => $i['total'] * $i['tax_percent'] / 100);
        $discount = $data['discount'] ?? 0;
        $total = round($subtotal + $tax - $discount, 2);
        $paid = min($data['paid_amount'] ?? 0, $total);

        $invoice = $tenant->invoices()->create([
            'customer_id' => $data['customer_id'] ?? null,
            'invoice_no' => $this->nextInvoiceNo($tenant),
            'customer_name' => $data['customer_name'] ?? null,
            'customer_phone' => $data['customer_phone'] ?? null,
            'customer_gst' => $data['customer_gst'] ?? null,
            'items' => $items->values()->all(),
            'subtotal' => $subtotal, 'discount' => $discount, 'tax' => round($tax, 2),
            'total' => $total, 'paid_amount' => $paid,
            'status' => $paid >= $total ? 'paid' : ($paid > 0 ? 'partial' : 'unpaid'),
            'due_date' => $data['due_date'] ?? null,
            'notes' => $data['notes'] ?? null,
        ]);

        return redirect()->route('tenant.invoices.print', [$tenant, $invoice])
            ->with('success', 'Invoice ' . $invoice->invoice_no . ' created.');
    }

    // 29: GST invoice print view (browser print = save as PDF)
    public function print(Tenant $tenant, Invoice $invoice)
    {
        abort_unless($invoice->tenant_id === $tenant->id, 404);
        return view('tenant.invoices.print', [
            'tenant' => $tenant, 'invoice' => $invoice, 'design' => $tenant->invoiceDesign(),
        ]);
    }

    // 30: 80mm thermal receipt
    public function thermal(Tenant $tenant, Invoice $invoice)
    {
        abort_unless($invoice->tenant_id === $tenant->id, 404);
        return view('tenant.invoices.thermal', [
            'tenant' => $tenant, 'invoice' => $invoice, 'design' => $tenant->invoiceDesign(),
        ]);
    }

    // 28: invoice designer with live preview
    public function designer(Tenant $tenant)
    {
        return view('tenant.invoices.designer', [
            'tenant' => $tenant,
            'design' => $tenant->invoiceDesign(),
            'sample' => $tenant->invoices()->latest()->first(),
        ]);
    }

    public function designerUpdate(Request $request, Tenant $tenant)
    {
        $design = $request->validate([
            'template' => 'required|in:modern,classic,thermal',
            'color' => 'required|string|max:9',
            'footer' => 'nullable|string|max:150',
            'show_logo' => 'nullable|boolean',
            'show_gst' => 'nullable|boolean',
            'show_phone' => 'nullable|boolean',
        ]);
        foreach (['show_logo', 'show_gst', 'show_phone'] as $k) {
            $design[$k] = (bool) ($design[$k] ?? false);
        }

        $settings = $tenant->settings ?? [];
        $settings['invoice'] = $design;
        $tenant->update(['settings' => $settings]);
        $tenant->logActivity('invoice-design', 'Invoice design updated (' . $design['template'] . ')');

        return back()->with('success', 'Invoice design saved. New invoices will use it.');
    }

    // 31: credit notes / refunds
    public function creditNotes(Tenant $tenant)
    {
        return view('tenant.invoices.credit-notes', [
            'tenant' => $tenant,
            'notes' => $tenant->creditNotes()->with('invoice')->latest()->paginate(20),
            'invoices' => $tenant->invoices()->latest()->take(30)->get(),
        ]);
    }

    public function storeCreditNote(Request $request, Tenant $tenant)
    {
        $data = $request->validate([
            'invoice_id' => 'required|integer',
            'amount' => 'required|numeric|min:1',
            'method' => 'required|in:cash,upi,card,bank',
            'reason' => 'nullable|string|max:150',
        ]);
        $invoice = $tenant->invoices()->findOrFail($data['invoice_id']);

        $tenant->creditNotes()->create($data + [
            'credit_no' => 'CN-' . (1001 + $tenant->creditNotes()->count()),
        ]);

        // refund reduces what customer has effectively paid
        $invoice->decrement('paid_amount', min($data['amount'], $invoice->paid_amount));
        $invoice->refresh();
        $invoice->update(['status' => $invoice->paid_amount <= 0 ? 'refunded' : 'partial']);

        return back()->with('success', 'Credit note created, ₹' . number_format($data['amount']) . ' refunded.');
    }

    // 32: due / udhar list
    public function dues(Tenant $tenant)
    {
        $invoices = $tenant->invoices()->with('customer')
            ->whereIn('status', ['unpaid', 'partial'])->orderBy('due_date')->get();

        return view('tenant.invoices.dues', [
            'tenant' => $tenant,
            'invoices' => $invoices,
            'totalDue' => $invoices->sum(fn ($i) => $i->dueAmount()),
        ]);
    }

    public function invoiceFromOrder(Tenant $tenant, Order $order): Invoice
    {
        if ($order->invoice) {
            return $order->invoice;
        }

        return $tenant->invoices()->create([
            'order_id' => $order->id,
            'customer_id' => $order->customer_id,
            'invoice_no' => $this->nextInvoiceNo($tenant),
            'customer_name' => $order->customer_name,
            'customer_phone' => $order->customer_phone,
            'items' => $order->items->map(fn ($i) => [
                'name' => $i->name . ($i->variant_name ? ' (' . $i->variant_name . ')' : ''),
                'qty' => $i->qty, 'price' => (float) $i->price,
                'tax_percent' => (float) $i->tax_percent, 'total' => (float) $i->total,
            ])->values()->all(),
            'subtotal' => $order->subtotal, 'discount' => $order->discount,
            'tax' => $order->tax, 'total' => $order->total,
            'paid_amount' => $order->paid_amount ?? 0,
            'status' => ($order->paid_amount ?? 0) >= $order->total ? 'paid'
                : (($order->paid_amount ?? 0) > 0 ? 'partial' : 'unpaid'),
        ]);
    }

    private function nextInvoiceNo(Tenant $tenant): string
    {
        return 'INV-' . (1001 + $tenant->invoices()->count());
    }
}
