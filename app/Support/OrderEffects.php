<?php

namespace App\Support;

use App\Models\Combo;
use App\Models\Coupon;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Support\Facades\DB;

/**
 * The money/stock side effects of placing an order, in one place so
 * POS, held-bill resume and kitchen cancel all stay consistent.
 *
 * apply()   - order becomes real (pending): deduct stock (product +
 *             combo components + recipe ingredients), count the
 *             coupon, add customer totals, redeem/earn loyalty and
 *             write the payment ledger rows.
 * reverse() - order is cancelled: undo exactly what apply() did,
 *             using the stock_snapshot taken at apply time.
 *
 * Held bills never call apply(), so nothing is deducted while held.
 * Both methods are idempotent via orders.effects_applied, and both
 * run in a transaction with the order row locked.
 */
class OrderEffects
{
    public static function apply(Order $order): void
    {
        DB::transaction(function () use ($order) {
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            if ($order->effects_applied) {
                return;
            }

            $snapshot = self::deductStock($order);

            if ($order->coupon_code) {
                Coupon::where('tenant_id', $order->tenant_id)
                    ->where('code', $order->coupon_code)
                    ->lockForUpdate()->first()?->increment('used_count');
            }

            $earned = $order->loyalty_points_earned;
            if ($order->customer_id) {
                $customer = Customer::whereKey($order->customer_id)
                    ->lockForUpdate()->first();
                if ($customer) {
                    $customer->total_orders = (int) $customer->total_orders + 1;
                    $customer->total_spent = round((float) $customer->total_spent + (float) $order->total, 2);

                    // redeem: never more than the balance right now
                    $redeem = min((int) $order->loyalty_points_redeemed, (int) $customer->loyalty_points);
                    if ($redeem > 0) {
                        $customer->loyalty_points -= $redeem;
                        $customer->loyaltyTransactions()->create([
                            'tenant_id' => $order->tenant_id,
                            'points' => -$redeem,
                            'reason' => "Redeemed on order {$order->order_no}",
                        ]);
                    }
                    $order->loyalty_points_redeemed = $redeem;

                    // earn from tenant settings, computed once and
                    // snapshotted so a cancel claws back the same number
                    if ($earned === null) {
                        $earnPer100 = (float) ($order->tenant->settings['loyalty']['earn_per_100'] ?? 1);
                        $earned = (int) floor(((float) $order->total / 100) * max($earnPer100, 0));
                    }
                    if ($earned > 0) {
                        $customer->loyalty_points += $earned;
                        $customer->loyaltyTransactions()->create([
                            'tenant_id' => $order->tenant_id,
                            'points' => $earned,
                            'reason' => "Earned on order {$order->order_no}",
                        ]);
                    }
                    $customer->save();
                }
            }

            self::applyPayments($order);

            if ($order->dining_table_id) {
                $order->table?->update(['status' => 'occupied']);
            }

            $order->forceFill([
                'effects_applied' => true,
                'stock_snapshot' => $snapshot,
                'loyalty_points_earned' => $earned ?? 0,
                'loyalty_points_redeemed' => (int) $order->loyalty_points_redeemed,
            ])->save();
        });
    }

    public static function reverse(Order $order): void
    {
        DB::transaction(function () use ($order) {
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            if (! $order->effects_applied) {
                // held bill (nothing applied) or legacy order: no
                // stock/coupon/customer moves to undo, but any
                // payment ledger rows must still be voided
                self::reversePayments($order);
                return;
            }

            self::restoreStock($order->stock_snapshot ?? []);

            if ($order->coupon_code) {
                $coupon = Coupon::where('tenant_id', $order->tenant_id)
                    ->where('code', $order->coupon_code)
                    ->lockForUpdate()->first();
                if ($coupon && $coupon->used_count > 0) {
                    $coupon->decrement('used_count');
                }
            }

            if ($order->customer_id) {
                $customer = Customer::whereKey($order->customer_id)
                    ->lockForUpdate()->first();
                if ($customer) {
                    $customer->total_orders = max(0, (int) $customer->total_orders - 1);
                    $customer->total_spent = max(0, round((float) $customer->total_spent - (float) $order->total, 2));

                    // refund redeemed points, claw back earned points
                    // (clawback is capped at the current balance)
                    $redeemed = (int) $order->loyalty_points_redeemed;
                    if ($redeemed > 0) {
                        $customer->loyalty_points += $redeemed;
                        $customer->loyaltyTransactions()->create([
                            'tenant_id' => $order->tenant_id,
                            'points' => $redeemed,
                            'reason' => "Refund, order {$order->order_no} cancelled",
                        ]);
                    }
                    $earned = (int) ($order->loyalty_points_earned ?? 0);
                    $claw = min($earned, (int) $customer->loyalty_points);
                    if ($claw > 0) {
                        $customer->loyalty_points -= $claw;
                        $customer->loyaltyTransactions()->create([
                            'tenant_id' => $order->tenant_id,
                            'points' => -$claw,
                            'reason' => "Reversed, order {$order->order_no} cancelled",
                        ]);
                    }
                    $customer->save();
                }
            }

            self::reversePayments($order);

            if ($order->dining_table_id) {
                $order->table?->update(['status' => 'free']);
            }

            // stock_snapshot / loyalty numbers stay on the row so an
            // un-cancel re-applies the same amounts; only the flag flips
            $order->forceFill(['effects_applied' => false])->save();
        });
    }

    /**
     * Deduct finished-product stock, combo component stock and recipe
     * ingredient stock. Returns the snapshot of what was actually
     * deducted ([{product_id, qty}]) - stock never goes below zero,
     * and untracked products (stock_qty null) are skipped.
     */
    private static function deductStock(Order $order): array
    {
        $wanted = []; // product_id => qty

        foreach ($order->items()->get() as $item) {
            $sold = []; // [product_id, qty] pairs this line consumes
            if ($item->product_id) {
                $sold[] = [$item->product_id, (int) $item->qty];
            } elseif ($item->combo_id) {
                $combo = Combo::where('tenant_id', $order->tenant_id)
                    ->with('items')->find($item->combo_id);
                foreach ($combo?->items ?? [] as $comboItem) {
                    $sold[] = [$comboItem->product_id, (int) $comboItem->qty * (int) $item->qty];
                }
            }

            foreach ($sold as [$productId, $qty]) {
                $wanted[$productId] = ($wanted[$productId] ?? 0) + $qty;

                // recipe ingredients are free-text rows {name, qty,
                // unit, cost}; deduct when an ingredient matches a
                // tracked product of this tenant by name
                $recipe = Product::where('tenant_id', $order->tenant_id)
                    ->with('recipe')->find($productId)?->recipe;
                foreach ($recipe?->ingredients ?? [] as $ingredient) {
                    $match = self::ingredientProduct($order->tenant_id, $ingredient, $qty);
                    if ($match) {
                        [$ingredientId, $ingredientQty] = $match;
                        $wanted[$ingredientId] = ($wanted[$ingredientId] ?? 0) + $ingredientQty;
                    }
                }
            }
        }

        $snapshot = [];
        // lock in id order so concurrent orders cannot deadlock
        $products = Product::where('tenant_id', $order->tenant_id)
            ->whereIn('id', array_keys($wanted))
            ->orderBy('id')->lockForUpdate()->get()->keyBy('id');

        foreach ($wanted as $productId => $qty) {
            $product = $products->get($productId);
            if (! $product || $product->stock_qty === null || $qty <= 0) {
                continue;
            }
            $deduct = min((int) $product->stock_qty, (int) $qty);
            if ($deduct > 0) {
                $product->stock_qty -= $deduct;
                $product->save();
                $snapshot[] = ['product_id' => (int) $productId, 'qty' => $deduct];
            }
        }

        return $snapshot;
    }

    private static function restoreStock(array $snapshot): void
    {
        if (! $snapshot) {
            return;
        }
        $products = Product::whereIn('id', collect($snapshot)->pluck('product_id'))
            ->orderBy('id')->lockForUpdate()->get()->keyBy('id');

        foreach ($snapshot as $row) {
            $product = $products->get($row['product_id']);
            if ($product && $product->stock_qty !== null) {
                $product->stock_qty += (int) $row['qty'];
                $product->save();
            }
        }
    }

    /**
     * Match one recipe ingredient row to a tenant product.
     * Returns [product_id, qty to deduct in the product's unit] or
     * null when there is no same-name product or the units cannot be
     * converted (only g/kg, ml/l and pc/pcs are understood; stock is
     * an integer column so the result is rounded).
     */
    private static function ingredientProduct(int $tenantId, array $ingredient, int $soldQty): ?array
    {
        $name = trim((string) ($ingredient['name'] ?? ''));
        $qty = (float) ($ingredient['qty'] ?? 0);
        if ($name === '' || $qty <= 0) {
            return null;
        }

        $product = Product::where('tenant_id', $tenantId)
            ->whereRaw('LOWER(name) = ?', [strtolower($name)])
            ->whereNotNull('stock_qty')->first();
        if (! $product) {
            return null;
        }

        $factor = self::unitFactor(
            strtolower(trim((string) ($ingredient['unit'] ?? ''))),
            strtolower(trim((string) $product->unit))
        );
        if ($factor === null) {
            return null;
        }

        $deduct = (int) round($qty * $soldQty * $factor);

        return $deduct > 0 ? [$product->id, $deduct] : null;
    }

    /** Multiply an amount in $from unit to express it in $to unit. */
    private static function unitFactor(string $from, string $to): ?float
    {
        if ($from === '' || $from === $to) {
            return 1.0;
        }
        $groups = [
            ['g' => 1.0, 'gram' => 1.0, 'grams' => 1.0, 'kg' => 1000.0],
            ['ml' => 1.0, 'l' => 1000.0, 'litre' => 1000.0, 'liter' => 1000.0],
            ['pc' => 1.0, 'pcs' => 1.0, 'piece' => 1.0, 'pieces' => 1.0],
        ];
        foreach ($groups as $group) {
            if (isset($group[$from], $group[$to])) {
                return $group[$from] / $group[$to];
            }
        }

        return null;
    }

    /**
     * Write/reactivate the payment ledger rows for this order. One
     * row per split entry, otherwise one row for paid_amount. If
     * rows already exist (partial payments, or a previous apply that
     * was reversed) they are reused, never duplicated.
     */
    private static function applyPayments(Order $order): void
    {
        $existing = $order->payments()->lockForUpdate()->get();
        if ($existing->isNotEmpty()) {
            $reactivated = false;
            foreach ($existing->where('status', 'cancelled') as $payment) {
                $payment->update(['status' => 'completed']);
                $reactivated = true;
                self::syncInvoicePaid($payment->invoice_id, (float) $payment->amount);
            }
            if ($reactivated) {
                $paid = $order->payments()->where('status', 'completed')->sum('amount');
                $order->paid_amount = round(min((float) $order->total, (float) $paid), 2);
                $order->save();
            }

            return;
        }

        $invoiceId = $order->invoice?->id;
        $rows = [];
        if ($order->payment_method === 'split' && $order->split_payments) {
            foreach ($order->split_payments as $split) {
                if ((float) ($split['amount'] ?? 0) > 0) {
                    $rows[] = [
                        'amount' => round((float) $split['amount'], 2),
                        'method' => in_array($split['method'] ?? '', ['cash', 'upi', 'card'], true)
                            ? $split['method'] : 'cash',
                        'notes' => 'Split bill' . (! empty($split['name']) ? ' - ' . $split['name'] : ''),
                    ];
                }
            }
        } elseif ((float) $order->paid_amount > 0) {
            $rows[] = [
                'amount' => round((float) $order->paid_amount, 2),
                'method' => in_array($order->payment_method, ['cash', 'upi', 'card'], true)
                    ? $order->payment_method : 'cash',
                'notes' => "POS order {$order->order_no}",
            ];
        }

        foreach ($rows as $row) {
            $order->payments()->create($row + [
                'tenant_id' => $order->tenant_id,
                'invoice_id' => $invoiceId,
                'customer_id' => $order->customer_id,
                'user_id' => $order->user_id,
                'status' => 'completed',
            ]);
        }
    }

    /** Void the ledger rows (kept for audit) and unwind invoice paid. */
    private static function reversePayments(Order $order): void
    {
        $payments = $order->payments()->where('status', 'completed')
            ->lockForUpdate()->get();
        if ($payments->isEmpty()) {
            return;
        }
        foreach ($payments as $payment) {
            $payment->update(['status' => 'cancelled']);
            self::syncInvoicePaid($payment->invoice_id, -(float) $payment->amount);
        }
        $order->paid_amount = 0;
        $order->save();
    }

    private static function syncInvoicePaid(?int $invoiceId, float $delta): void
    {
        if (! $invoiceId || $delta == 0) {
            return;
        }
        $invoice = \App\Models\Invoice::whereKey($invoiceId)->lockForUpdate()->first();
        if (! $invoice) {
            return;
        }
        $invoice->paid_amount = max(0, round((float) $invoice->paid_amount + $delta, 2));
        $invoice->status = $invoice->paid_amount >= (float) $invoice->total && (float) $invoice->total > 0
            ? 'paid'
            : ($invoice->paid_amount > 0 ? 'partial' : 'unpaid');
        $invoice->save();
    }
}
