<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Tenant;
use App\Support\OrderEffects;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Modules 17 + 21 + 22 + 23: billing counter.
 * One screen handles dine-in, takeaway and delivery; split bill and
 * hold-bill live in the same cart. Payment (25) is recorded here too.
 *
 * Money rules: prices/tax always come from the database (product,
 * variant, addon, combo), never from the client payload. Discount
 * (manual + coupon + loyalty) is capped at the subtotal and GST is
 * charged on the discounted amount, per product rate.
 */
class PosController extends Controller
{
    public function index(Tenant $tenant)
    {
        return view('tenant.pos.index', [
            'tenant' => $tenant,
            'categories' => $tenant->categories()->where('is_active', true)
                ->orderBy('sort_order')->get(),
            'products' => $tenant->products()->where('is_available', true)
                ->with(['category', 'variants'])->orderBy('name')->get(),
            'combos' => $tenant->combos()->where('is_active', true)->with('items.product')->get(),
            'addons' => $tenant->addons()->where('is_active', true)->get(),
            'tables' => $tenant->diningTables()->orderBy('name')->get(),
            'coupons' => $tenant->coupons()->where('is_active', true)->get(),
            'heldOrders' => $tenant->orders()->where('status', 'held')
                ->with('items')->latest()->take(10)->get(),
            'loyalty' => $tenant->settings['loyalty'] ?? ['earn_per_100' => 1, 'point_value' => 1],
        ]);
    }

    // create order from cart (also used for hold bill: status=held)
    public function store(Request $request, Tenant $tenant)
    {
        // client-sent name/price/tax_percent are accepted for payload
        // compatibility but ignored - see priceLines()
        $data = $request->validate([
            'type' => 'required|in:dine_in,takeaway,delivery',
            'status' => 'nullable|in:held,pending',
            'dining_table_id' => 'nullable|integer',
            'customer_id' => 'nullable|integer',
            'customer_name' => 'nullable|string|max:100',
            'customer_phone' => 'nullable|string|max:20',
            'delivery_address' => 'nullable|string|max:500',
            'coupon_code' => 'nullable|string|max:30',
            'manual_discount' => 'nullable|numeric|min:0',
            'manual_discount_percent' => 'nullable|numeric|min:0|max:100',
            'loyalty_points' => 'nullable|integer|min:0',
            'payment_method' => 'nullable|in:cash,upi,card,split',
            'paid_amount' => 'nullable|numeric|min:0',
            'split_payments' => 'nullable|array',
            'split_payments.*.name' => 'nullable|string|max:60',
            'split_payments.*.amount' => 'required|numeric|min:0',
            'split_payments.*.method' => 'nullable|in:cash,upi,card',
            'notes' => 'nullable|string|max:300',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'nullable|integer',
            'items.*.combo_id' => 'nullable|integer',
            'items.*.variant_id' => 'nullable|integer',
            'items.*.name' => 'nullable|string|max:150',
            'items.*.variant_name' => 'nullable|string|max:60',
            'items.*.price' => 'nullable|numeric|min:0',
            'items.*.qty' => 'required|integer|min:1|max:100',
            'items.*.tax_percent' => 'nullable|numeric|min:0|max:28',
            'items.*.addons' => 'nullable|array',
            'items.*.addons.*.id' => 'nullable|integer',
            'items.*.addons.*.name' => 'nullable|string|max:80',
            'items.*.addons.*.price' => 'nullable|numeric|min:0',
        ]);

        if (! empty($data['dining_table_id'])
            && ! $tenant->diningTables()->whereKey($data['dining_table_id'])->exists()) {
            throw ValidationException::withMessages([
                'dining_table_id' => 'That table does not belong to this business.',
            ]);
        }

        $lines = $this->priceLines($tenant, $data['items']);
        $subtotal = round(collect($lines)->sum('total'), 2);

        // customer is identified up front (loyalty redeem needs the
        // balance); totals/points only move when the order is placed
        $customer = $this->resolveCustomer($tenant, $data);

        $coupon = null;
        $couponDiscount = 0;
        if (! empty($data['coupon_code'])) {
            $coupon = $tenant->coupons()
                ->where('code', strtoupper(trim($data['coupon_code'])))->first();
            $couponDiscount = $coupon?->discountFor($subtotal) ?? 0;
            if (! $coupon || $couponDiscount <= 0) {
                $coupon = null; // unusable coupon is not stored on the order
            }
        }

        $manualDiscount = round((float) ($data['manual_discount'] ?? 0)
            + $subtotal * (float) ($data['manual_discount_percent'] ?? 0) / 100, 2);

        // loyalty redeem: capped by balance and by what is left of
        // the bill after manual/coupon discount, valued from settings
        $pointValue = (float) ($tenant->settings['loyalty']['point_value'] ?? 1);
        $redeemPoints = 0;
        $loyaltyDiscount = 0;
        if ($customer && ! empty($data['loyalty_points']) && $pointValue > 0) {
            $remaining = max(0, $subtotal - $manualDiscount - $couponDiscount);
            $redeemPoints = min(
                (int) $data['loyalty_points'],
                (int) $customer->loyalty_points,
                (int) floor($remaining / $pointValue)
            );
            $loyaltyDiscount = round($redeemPoints * $pointValue, 2);
        }

        // total discount can never exceed the subtotal
        $discount = round(min($subtotal, $manualDiscount + $couponDiscount + $loyaltyDiscount), 2);
        if ($discount < $manualDiscount + $couponDiscount + $loyaltyDiscount) {
            // keep the loyalty snapshot honest if the cap bit into it
            $loyaltyDiscount = max(0, round($discount - $manualDiscount - $couponDiscount, 2));
            $redeemPoints = $pointValue > 0 ? (int) floor($loyaltyDiscount / $pointValue) : 0;
            $loyaltyDiscount = round($redeemPoints * $pointValue, 2);
            $discount = round(min($subtotal, $manualDiscount + $couponDiscount + $loyaltyDiscount), 2);
        }

        // GST after discount, allocated across lines by value so each
        // product keeps its own rate
        $tax = 0;
        foreach ($lines as $line) {
            $taxable = $subtotal > 0 ? $line['total'] * ($subtotal - $discount) / $subtotal : 0;
            $tax += $taxable * $line['tax_percent'] / 100;
        }
        $tax = round($tax, 2);
        $total = round(max(0, $subtotal - $discount + $tax), 2);

        $status = $data['status'] ?? 'pending';
        $paymentMethod = $data['payment_method'] ?? 'cash';
        $splitPayments = $data['split_payments'] ?? null;

        if ($paymentMethod === 'split' || ! empty($splitPayments)) {
            $splitSum = round(collect($splitPayments ?? [])->sum('amount'), 2);
            if (abs($splitSum - $total) > 0.01) {
                throw ValidationException::withMessages([
                    'split_payments' => "Split payments (₹{$splitSum}) must add up to the bill total (₹{$total}).",
                ]);
            }
            $paymentMethod = 'split';
        }

        // overpaying at the counter is change, not extra paid_amount.
        // For a held bill this is only the intended payment, recorded
        // as ledger rows when the bill is resumed.
        $paidAmount = round(min((float) ($data['paid_amount'] ?? $total), $total), 2);
        if ($paymentMethod === 'split') {
            $paidAmount = $total;
        }

        $order = $this->createOrderWithUniqueNumber($tenant, function (string $orderNo, string $kotNo) use (
            $tenant, $data, $lines, $subtotal, $discount, $tax, $total, $coupon,
            $customer, $redeemPoints, $loyaltyDiscount, $status, $paymentMethod,
            $paidAmount, $splitPayments
        ) {
            $customer ??= ! empty($data['customer_phone'])
                ? $tenant->customers()->firstOrCreate(
                    ['phone' => $data['customer_phone']],
                    ['name' => $data['customer_name'] ?: 'Walk-in', 'address' => $data['delivery_address'] ?? null]
                )
                : null;

            $order = $tenant->orders()->create([
                'dining_table_id' => $data['dining_table_id'] ?? null,
                'customer_id' => $customer?->id,
                'user_id' => auth()->id(),
                'order_no' => $orderNo,
                'type' => $data['type'],
                'status' => $status,
                'customer_name' => $data['customer_name'] ?? $customer?->name,
                'customer_phone' => $data['customer_phone'] ?? $customer?->phone,
                'delivery_address' => $data['delivery_address'] ?? null,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'coupon_code' => $coupon?->code,
                'tax' => $tax,
                'total' => $total,
                'payment_method' => $paymentMethod,
                'paid_amount' => $paidAmount,
                'split_payments' => $splitPayments,
                'kot_no' => $kotNo,
                'notes' => $data['notes'] ?? null,
                'loyalty_points_redeemed' => $redeemPoints,
                'loyalty_discount' => $loyaltyDiscount,
            ]);

            foreach ($lines as $line) {
                $order->items()->create($line);
            }

            // held bill: no stock, coupon, customer or loyalty moves
            // until it is resumed; placed order applies them now
            if ($status !== 'held') {
                OrderEffects::apply($order);
            }

            return $order->fresh();
        });

        $tenant->logActivity('pos', "Order {$order->order_no} ({$order->type}) ₹{$order->total}");

        return response()->json([
            'order_no' => $order->order_no,
            'kot_no' => $order->kot_no,
            'subtotal' => (float) $order->subtotal,
            'discount' => (float) $order->discount,
            'tax' => (float) $order->tax,
            'total' => (float) $order->total,
            'status' => $order->status,
            'kot_url' => route('tenant.kot.show', [$tenant, $order]),
        ]);
    }

    /**
     * Price every cart line from the database. Client name/price/tax
     * are ignored; a line must resolve to a tenant product (with an
     * optional variant) or a tenant combo, and addons must resolve
     * to tenant addons by id (falling back to name for old clients).
     */
    private function priceLines(Tenant $tenant, array $items): array
    {
        $lines = [];

        foreach ($items as $i => $item) {
            $qty = (int) $item['qty'];
            $productId = null;
            $comboId = null;
            $variantName = null;

            if (! empty($item['combo_id'])
                || (empty($item['product_id']) && ! empty($item['name'])
                    && $tenant->combos()->where('name', $item['name'])->exists())) {
                $combo = ! empty($item['combo_id'])
                    ? $tenant->combos()->where('is_active', true)->with('items.product')->find($item['combo_id'])
                    : $tenant->combos()->where('is_active', true)->with('items.product')
                        ->where('name', $item['name'])->first();
                if (! $combo) {
                    throw ValidationException::withMessages([
                        "items.{$i}.combo_id" => 'That combo is not available.',
                    ]);
                }
                $comboId = $combo->id;
                $name = $combo->name;
                $price = (float) $combo->price;
                // combo GST: value-weighted rate of its components,
                // falling back to the tenant rate
                $mrp = $combo->items->sum(fn ($ci) => (float) ($ci->product?->price ?? 0) * $ci->qty);
                $taxPercent = $mrp > 0
                    ? round($combo->items->sum(fn ($ci) => (float) ($ci->product?->price ?? 0) * $ci->qty
                        * (float) ($ci->product?->tax_percent ?? $tenant->tax_percent)) / $mrp, 2)
                    : (float) $tenant->tax_percent;
            } else {
                $product = ! empty($item['product_id'])
                    ? $tenant->products()->where('is_available', true)->with('variants')->find($item['product_id'])
                    : null;
                if (! $product) {
                    throw ValidationException::withMessages([
                        "items.{$i}.product_id" => 'That product is not available.',
                    ]);
                }
                $productId = $product->id;
                $name = $product->name;
                $price = (float) $product->price;
                $taxPercent = (float) $product->tax_percent;

                $variant = null;
                if (! empty($item['variant_id'])) {
                    $variant = $product->variants->firstWhere('id', (int) $item['variant_id']);
                    if (! $variant) {
                        throw ValidationException::withMessages([
                            "items.{$i}.variant_id" => 'That size does not belong to this product.',
                        ]);
                    }
                } elseif (! empty($item['variant_name'])) {
                    $variant = $product->variants->firstWhere('name', $item['variant_name']);
                    if (! $variant) {
                        throw ValidationException::withMessages([
                            "items.{$i}.variant_name" => 'That size does not belong to this product.',
                        ]);
                    }
                }
                if ($variant) {
                    $variantName = $variant->name;
                    $price = (float) $variant->price;
                }
            }

            $addons = [];
            $addonTotal = 0;
            foreach ($item['addons'] ?? [] as $j => $addonInput) {
                $addon = ! empty($addonInput['id'])
                    ? $tenant->addons()->where('is_active', true)->find($addonInput['id'])
                    : (! empty($addonInput['name'])
                        ? $tenant->addons()->where('is_active', true)->where('name', $addonInput['name'])->first()
                        : null);
                if (! $addon) {
                    throw ValidationException::withMessages([
                        "items.{$i}.addons.{$j}" => 'That add-on is not available.',
                    ]);
                }
                if (collect($addons)->contains('id', $addon->id)) {
                    continue; // same add-on twice on one line charges once
                }
                $addons[] = ['id' => $addon->id, 'name' => $addon->name, 'price' => (float) $addon->price];
                $addonTotal += (float) $addon->price;
            }

            $lines[] = [
                'product_id' => $productId,
                'combo_id' => $comboId,
                'name' => $name,
                'variant_name' => $variantName,
                'addons' => $addons ?: null,
                'price' => round($price, 2),
                'qty' => $qty,
                'tax_percent' => $taxPercent,
                'total' => round(($price + $addonTotal) * $qty, 2),
            ];
        }

        return $lines;
    }

    private function resolveCustomer(Tenant $tenant, array $data)
    {
        if (! empty($data['customer_id'])) {
            $customer = $tenant->customers()->find($data['customer_id']);
            if (! $customer) {
                throw ValidationException::withMessages([
                    'customer_id' => 'That customer does not belong to this business.',
                ]);
            }

            return $customer;
        }

        if (! empty($data['customer_phone'])) {
            // lookup only here; the customer row is created inside
            // the order transaction so a rejected bill creates nobody
            return $tenant->customers()->where('phone', $data['customer_phone'])->first();
        }

        return null;
    }

    /**
     * Tenant + date sequence (SB-20261226-0001) generated under a
     * tenant-row lock, with the unique (tenant_id, order_no) index
     * as backstop: on a unique clash the whole creation is retried
     * with the next number.
     */
    private function createOrderWithUniqueNumber(Tenant $tenant, callable $create): Order
    {
        $prefix = strtoupper(substr($tenant->slug, 0, 2)) . '-' . now()->format('Ymd') . '-';

        for ($attempt = 1; ; $attempt++) {
            try {
                return DB::transaction(function () use ($tenant, $prefix, $create) {
                    // serialize number generation per tenant
                    Tenant::whereKey($tenant->id)->lockForUpdate()->first();

                    $seq = $tenant->orders()->whereDate('created_at', today())->count() + 1;
                    while ($tenant->orders()->where('order_no', $prefix . str_pad($seq, 4, '0', STR_PAD_LEFT))->exists()) {
                        $seq++;
                    }
                    $orderNo = $prefix . str_pad($seq, 4, '0', STR_PAD_LEFT);

                    return $create($orderNo, 'KOT-' . now()->format('Ymd') . '-' . str_pad($seq, 4, '0', STR_PAD_LEFT));
                });
            } catch (QueryException $e) {
                if ($attempt >= 5 || ! str_contains(strtolower($e->getMessage()), 'order_no')) {
                    throw $e;
                }
                // another counter took the number first; retry
            }
        }
    }

    // orders list, filter by type: all / dine_in / takeaway / delivery
    public function orders(Request $request, Tenant $tenant)
    {
        return view('tenant.pos.orders', [
            'tenant' => $tenant,
            'type' => $request->type ?? 'all',
            'orders' => $tenant->orders()->with(['items', 'table'])
                ->when($request->type && $request->type !== 'all',
                    fn ($q) => $q->where('type', $request->type))
                ->latest()->paginate(20)->withQueryString(),
        ]);
    }

    // 23: split an existing bill between people and mark paid
    public function split(Request $request, Tenant $tenant, Order $order)
    {
        abort_unless($order->tenant_id === $tenant->id, 404);
        abort_if(in_array($order->status, ['held', 'cancelled'], true), 422,
            'A held or cancelled bill cannot be split.');

        $data = $request->validate([
            'split_payments' => 'required|array|min:2',
            'split_payments.*.name' => 'nullable|string|max:60',
            'split_payments.*.amount' => 'required|numeric|min:0',
            'split_payments.*.method' => 'nullable|in:cash,upi,card',
        ]);

        $splitSum = round(collect($data['split_payments'])->sum('amount'), 2);
        if (abs($splitSum - (float) $order->total) > 0.01) {
            return back()->with('error',
                "Split payments (₹{$splitSum}) must add up to the bill total (₹{$order->total}).");
        }

        DB::transaction(function () use ($order, $data) {
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            // the split replaces how this bill was paid, so replace
            // the ledger rows too instead of double-counting them
            $invoiceId = $order->invoice?->id;
            $order->payments()->where('status', 'completed')->update(['status' => 'cancelled']);
            foreach ($data['split_payments'] as $split) {
                if ((float) $split['amount'] <= 0) {
                    continue;
                }
                $order->payments()->create([
                    'tenant_id' => $order->tenant_id,
                    'invoice_id' => $invoiceId,
                    'customer_id' => $order->customer_id,
                    'user_id' => auth()->id(),
                    'amount' => round((float) $split['amount'], 2),
                    'method' => $split['method'] ?? 'cash',
                    'notes' => 'Split bill' . (! empty($split['name']) ? ' - ' . $split['name'] : ''),
                    'status' => 'completed',
                ]);
            }
            $order->update([
                'split_payments' => $data['split_payments'],
                'payment_method' => 'split',
                'paid_amount' => (float) $order->total,
            ]);
            if ($invoiceId) {
                $invoice = $order->invoice()->lockForUpdate()->first();
                $invoice->update([
                    'paid_amount' => (float) $invoice->total,
                    'status' => 'paid',
                ]);
            }
        });

        return back()->with('success', "Bill {$order->order_no} split between "
            . count($data['split_payments']) . ' people.');
    }

    /**
     * Resume a held bill: it becomes a real pending order and only
     * now are stock, coupon, customer totals, loyalty and payments
     * applied. Needs a route (none exists yet):
     *   POST /pos/orders/{order}/resume -> PosController@resumeHeld
     *   name tenant.pos.resume, permission pos.use
     * Until then the kitchen status endpoint can also move a held
     * order to pending with the same effects.
     */
    public function resumeHeld(Request $request, Tenant $tenant, Order $order)
    {
        abort_unless($order->tenant_id === $tenant->id && $order->status === 'held', 404);

        $data = $request->validate([
            'payment_method' => 'nullable|in:cash,upi,card,split',
            'paid_amount' => 'nullable|numeric|min:0',
            'split_payments' => 'nullable|array',
            'split_payments.*.name' => 'nullable|string|max:60',
            'split_payments.*.amount' => 'required|numeric|min:0',
            'split_payments.*.method' => 'nullable|in:cash,upi,card',
        ]);

        DB::transaction(function () use ($order, $data) {
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            abort_unless($order->status === 'held', 404);

            $updates = ['status' => 'pending'];
            if (! empty($data['payment_method'])) {
                $updates['payment_method'] = $data['payment_method'];
            }
            if (! empty($data['split_payments'])) {
                $splitSum = round(collect($data['split_payments'])->sum('amount'), 2);
                if (abs($splitSum - (float) $order->total) > 0.01) {
                    throw ValidationException::withMessages([
                        'split_payments' => "Split payments (₹{$splitSum}) must add up to the bill total (₹{$order->total}).",
                    ]);
                }
                $updates['split_payments'] = $data['split_payments'];
                $updates['payment_method'] = 'split';
                $updates['paid_amount'] = (float) $order->total;
            } elseif (isset($data['paid_amount'])) {
                $updates['paid_amount'] = round(min((float) $data['paid_amount'], (float) $order->total), 2);
            }
            $order->update($updates);

            OrderEffects::apply($order);
        });

        $tenant->logActivity('pos', "Held bill {$order->order_no} resumed");

        if ($request->expectsJson()) {
            return response()->json([
                'order_no' => $order->order_no,
                'total' => (float) $order->fresh()->total,
                'status' => 'pending',
                'kot_url' => route('tenant.kot.show', [$tenant, $order]),
            ]);
        }

        return back()->with('success', "Held bill {$order->order_no} resumed and sent to kitchen.");
    }

    public function destroyHeld(Tenant $tenant, Order $order)
    {
        abort_unless($order->tenant_id === $tenant->id && $order->status === 'held', 404);
        // held bills never deducted stock/coupon/loyalty, so there is
        // nothing to restore; reverse() is a no-op safeguard anyway
        OrderEffects::reverse($order);
        $order->delete();

        return back()->with('success', 'Held bill removed.');
    }
}
