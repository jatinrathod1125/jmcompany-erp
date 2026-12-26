<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

// Modules 25 (Payments) + 26 (Day Close)
class PaymentController extends Controller
{
    public function index(Tenant $tenant)
    {
        return view('tenant.payments.index', [
            'tenant' => $tenant,
            'payments' => $tenant->payments()->with(['order', 'customer'])->latest()->paginate(20),
            'todayTotal' => $tenant->payments()->completed()->whereDate('created_at', today())->sum('amount'),
            'byMethod' => $tenant->payments()->completed()->whereDate('created_at', today())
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
            'order_id' => ['nullable', Rule::exists('orders', 'id')->where('tenant_id', $tenant->id)],
            'invoice_id' => ['nullable', Rule::exists('invoices', 'id')->where('tenant_id', $tenant->id)],
            'amount' => 'required|numeric|min:1',
            'method' => 'required|in:cash,upi,card,bank',
            'reference' => 'nullable|string|max:60',
            'notes' => 'nullable|string|max:150',
        ]);

        $result = DB::transaction(function () use ($tenant, $data) {
            $order = ! empty($data['order_id'])
                ? $tenant->orders()->whereKey($data['order_id'])->lockForUpdate()->firstOrFail() : null;
            $invoice = ! empty($data['invoice_id'])
                ? $tenant->invoices()->whereKey($data['invoice_id'])->lockForUpdate()->firstOrFail() : null;
            abort_unless($order || $invoice, 422);

            // an order and its invoice are the same bill: resolve the
            // linked pair so one payment settles both, recorded once
            if ($invoice && $invoice->order_id) {
                abort_if($order && $order->id !== $invoice->order_id, 422,
                    'That invoice belongs to a different order.');
                $order ??= $tenant->orders()->whereKey($invoice->order_id)
                    ->lockForUpdate()->first();
            }
            if ($order && ! $invoice) {
                $invoice = $order->invoice()->lockForUpdate()->first();
            }

            if ($order && in_array($order->status, ['held', 'cancelled'], true)) {
                return ['error' => 'A held or cancelled order cannot take payments.'];
            }
            if ($invoice && $invoice->status === 'refunded') {
                return ['error' => 'That invoice was refunded and cannot take payments.'];
            }

            // overpay guard: never take more than the smaller due of
            // the linked order/invoice pair
            $dues = [];
            if ($order) {
                $dues[] = max(0, round((float) $order->total - (float) $order->paid_amount, 2));
            }
            if ($invoice) {
                $dues[] = $invoice->dueAmount();
            }
            $due = min($dues);
            $amount = round((float) $data['amount'], 2);
            if ($amount > $due + 0.01) {
                return ['error' => 'Payment ₹' . number_format($amount, 2)
                    . ' is more than the due amount ₹' . number_format($due, 2) . '.'];
            }

            $tenant->payments()->create([
                'order_id' => $order?->id,
                'invoice_id' => $invoice?->id,
                'customer_id' => $order?->customer_id ?? $invoice?->customer_id,
                'user_id' => auth()->id(),
                'amount' => $amount,
                'method' => $data['method'],
                'reference' => $data['reference'] ?? null,
                'notes' => $data['notes'] ?? null,
                'status' => 'completed',
            ]);

            if ($order) {
                $order->paid_amount = round(min((float) $order->total,
                    (float) $order->paid_amount + $amount), 2);
                $order->save();
            }
            if ($invoice) {
                $invoice->paid_amount = round(min((float) $invoice->total,
                    (float) $invoice->paid_amount + $amount), 2);
                $invoice->status = $invoice->dueAmount() <= 0.01 ? 'paid' : 'partial';
                $invoice->save();
            }

            return ['amount' => $amount];
        });

        if (! empty($result['error'])) {
            return back()->with('error', $result['error']);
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
            'expected_cash' => $s['expected_cash'],
            'actual_cash' => $data['actual_cash'],
            'difference' => round($data['actual_cash'] - $s['expected_cash'], 2),
            'notes' => $data['notes'] ?? null,
        ]);

        $tenant->logActivity('day-close', 'Day closed, cash ₹' . number_format($data['actual_cash']));

        return back()->with('success', 'Day closed. Register summary saved.');
    }

    private function todaySummary(Tenant $tenant): array
    {
        // every completed payment taken today, whatever it was
        // against (POS order, invoice, due collection) - one ledger
        // row per receipt, so nothing is counted twice
        $payments = $tenant->payments()->completed()
            ->whereDate('created_at', today())->get();
        $orders = $tenant->orders()->today()->whereNotIn('status', ['held', 'cancelled']);

        $byMethod = ['cash' => 0.0, 'upi' => 0.0, 'card' => 0.0];
        foreach ($payments as $payment) {
            $method = $payment->method === 'bank' ? 'card' : $payment->method;
            if (isset($byMethod[$method])) {
                $byMethod[$method] += (float) $payment->amount;
            }
        }

        // legacy/seeded POS orders paid at the counter before payment
        // rows existed: count their paid_amount only when the order
        // has no completed payment rows at all
        $legacyOrders = (clone $orders)
            ->whereDoesntHave('payments', fn ($q) => $q->where('status', 'completed'))
            ->where('paid_amount', '>', 0)->get();
        foreach ($legacyOrders as $order) {
            if ($order->payment_method === 'split' && $order->split_payments) {
                foreach ($order->split_payments as $split) {
                    $method = $split['method'] ?? 'cash';
                    if (isset($byMethod[$method])) {
                        $byMethod[$method] += (float) ($split['amount'] ?? 0);
                    }
                }
            } elseif (isset($byMethod[$order->payment_method])) {
                $byMethod[$order->payment_method] += (float) $order->paid_amount;
            }
        }

        $refunds = $tenant->creditNotes()->whereDate('created_at', today())->get();
        $cashRefunds = (float) $refunds->where('method', 'cash')->sum('amount');

        return [
            'orders' => $orders->count(),
            'total' => (clone $orders)->sum('total'),
            'cash' => round($byMethod['cash'], 2),
            'upi' => round($byMethod['upi'], 2),
            'card' => round($byMethod['card'], 2),
            'refunds' => round((float) $refunds->sum('amount'), 2),
            // what should physically be in the drawer
            'expected_cash' => round($byMethod['cash'] - $cashRefunds, 2),
            'due' => $tenant->invoices()->whereIn('status', ['unpaid', 'partial'])->get()->sum(fn ($i) => $i->dueAmount()),
        ];
    }
}
