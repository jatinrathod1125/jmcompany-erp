<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use Illuminate\Http\Request;

// Modules 25 (Payments) + 26 (Day Close)
class PaymentController extends Controller
{
    public function index(Tenant $tenant)
    {
        return view('tenant.payments.index', [
            'tenant' => $tenant,
            'payments' => $tenant->payments()->with(['order', 'customer'])->latest()->paginate(20),
            'todayTotal' => $tenant->payments()->whereDate('created_at', today())->sum('amount'),
            'byMethod' => $tenant->payments()->whereDate('created_at', today())
                ->selectRaw('method, sum(amount) as total')->groupBy('method')->pluck('total', 'method'),
            // orders/invoices still waiting for money = partial payment targets
            'dueOrders' => $tenant->orders()->whereNotIn('status', ['held', 'cancelled'])
                ->whereColumn('paid_amount', '<', 'total')->latest()->get(),
            'dueInvoices' => $tenant->invoices()->whereIn('status', ['unpaid', 'partial'])->latest()->get(),
        ]);
    }

    // record a (partial) payment against an order or invoice
    public function store(Request $request, Tenant $tenant)
    {
        $data = $request->validate([
            'order_id' => 'nullable|integer',
            'invoice_id' => 'nullable|integer',
            'amount' => 'required|numeric|min:1',
            'method' => 'required|in:cash,upi,card,bank',
            'reference' => 'nullable|string|max:60',
            'notes' => 'nullable|string|max:150',
        ]);

        $order = !empty($data['order_id']) ? $tenant->orders()->findOrFail($data['order_id']) : null;
        $invoice = !empty($data['invoice_id']) ? $tenant->invoices()->findOrFail($data['invoice_id']) : null;
        abort_unless($order || $invoice, 422);

        $tenant->payments()->create([
            'order_id' => $order?->id,
            'customer_id' => $order?->customer_id ?? $invoice?->customer_id,
            'user_id' => auth()->id(),
            'amount' => $data['amount'],
            'method' => $data['method'],
            'reference' => $data['reference'] ?? null,
            'notes' => $data['notes'] ?? null,
        ]);

        if ($order) {
            $order->increment('paid_amount', $data['amount']);
        }
        if ($invoice) {
            $invoice->increment('paid_amount', $data['amount']);
            $invoice->refresh();
            $invoice->update(['status' => $invoice->dueAmount() <= 0 ? 'paid' : 'partial']);
        }

        $tenant->logActivity('payment', '₹' . number_format($data['amount']) . ' received via ' . strtoupper($data['method']));

        return back()->with('success', 'Payment recorded ₹' . number_format($data['amount']));
    }

    // ---- 26: day close ----
    public function dayClose(Tenant $tenant)
    {
        return view('tenant.payments.day-close', [
            'tenant' => $tenant,
            'summary' => $this->todaySummary($tenant),
            'history' => $tenant->dayCloses()->latest('date')->take(14)->get(),
            'alreadyClosed' => $tenant->dayCloses()->whereDate('date', today())->exists(),
        ]);
    }

    public function storeDayClose(Request $request, Tenant $tenant)
    {
        $data = $request->validate([
            'actual_cash' => 'required|numeric|min:0',
            'notes' => 'nullable|string|max:200',
        ]);
        $s = $this->todaySummary($tenant);

        $tenant->dayCloses()->updateOrCreate(['date' => today()->toDateString()], [
            'user_id' => auth()->id(),
            'orders_count' => $s['orders'],
            'total_sales' => $s['total'],
            'cash_sales' => $s['cash'],
            'upi_sales' => $s['upi'],
            'card_sales' => $s['card'],
            'refunds' => $s['refunds'],
            'expected_cash' => $s['cash'],
            'actual_cash' => $data['actual_cash'],
            'difference' => $data['actual_cash'] - $s['cash'],
            'notes' => $data['notes'] ?? null,
        ]);

        $tenant->logActivity('day-close', 'Day closed, cash ₹' . number_format($data['actual_cash']));

        return back()->with('success', 'Day closed. Register summary saved.');
    }

    private function todaySummary(Tenant $tenant): array
    {
        $payments = $tenant->payments()->whereDate('created_at', today())->get();
        $orders = $tenant->orders()->today()->whereNotIn('status', ['held', 'cancelled']);

        // POS orders paid at counter may not have a payment row yet,
        // so fall back to order totals when payments table is empty today
        $cash = $payments->where('method', 'cash')->sum('amount');
        $upi = $payments->where('method', 'upi')->sum('amount');
        $card = $payments->where('method', 'card')->sum('amount');
        if ($payments->isEmpty()) {
            $cash = (clone $orders)->where('payment_method', 'cash')->sum('paid_amount');
            $upi = (clone $orders)->where('payment_method', 'upi')->sum('paid_amount');
            $card = (clone $orders)->where('payment_method', 'card')->sum('paid_amount');
        }

        return [
            'orders' => $orders->count(),
            'total' => (clone $orders)->sum('total'),
            'cash' => $cash, 'upi' => $upi, 'card' => $card,
            'refunds' => $tenant->creditNotes()->whereDate('created_at', today())->sum('amount'),
            'due' => $tenant->invoices()->whereIn('status', ['unpaid', 'partial'])->get()->sum(fn ($i) => $i->dueAmount()),
        ];
    }
}
