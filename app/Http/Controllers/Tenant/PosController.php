<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Modules 17 + 21 + 22 + 23: billing counter.
 * One screen handles dine-in, takeaway and delivery; split bill and
 * hold-bill live in the same cart. Payment (25) is recorded here too.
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
        ]);
    }

    // create order from cart (also used for hold bill: status=held)
    public function store(Request $request, Tenant $tenant)
    {
        $data = $request->validate([
            'type' => 'required|in:dine_in,takeaway,delivery',
            'status' => 'nullable|in:held,pending',
            'dining_table_id' => 'nullable|exists:dining_tables,id',
            'customer_name' => 'nullable|string|max:100',
            'customer_phone' => 'nullable|string|max:20',
            'delivery_address' => 'nullable|string|max:500',
            'coupon_code' => 'nullable|string|max:30',
            'manual_discount' => 'nullable|numeric|min:0',
            'payment_method' => 'nullable|in:cash,upi,card,split',
            'paid_amount' => 'nullable|numeric|min:0',
            'split_payments' => 'nullable|array',
            'split_payments.*.name' => 'nullable|string|max:60',
            'split_payments.*.amount' => 'required|numeric|min:0',
            'split_payments.*.method' => 'nullable|in:cash,upi,card',
            'notes' => 'nullable|string|max:300',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'nullable|exists:products,id',
            'items.*.name' => 'required|string|max:150',
            'items.*.variant_name' => 'nullable|string|max:60',
            'items.*.price' => 'required|numeric|min:0',
            'items.*.qty' => 'required|integer|min:1|max:100',
            'items.*.tax_percent' => 'nullable|numeric|min:0|max:28',
            'items.*.addons' => 'nullable|array',
            'items.*.addons.*.name' => 'required|string|max:80',
            'items.*.addons.*.price' => 'required|numeric|min:0',
        ]);

        // totals are always calculated on server, never trusted from JS
        $subtotal = 0;
        $tax = 0;
        foreach ($data['items'] as $item) {
            $addonTotal = collect($item['addons'] ?? [])->sum('price');
            $line = ($item['price'] + $addonTotal) * $item['qty'];
            $subtotal += $line;
            $tax += $line * ($item['tax_percent'] ?? $tenant->tax_percent) / 100;
        }

        $discount = (float) ($data['manual_discount'] ?? 0);
        $coupon = null;
        if (! empty($data['coupon_code'])) {
            $coupon = $tenant->coupons()
                ->where('code', strtoupper($data['coupon_code']))->first();
            $discount += $coupon?->discountFor($subtotal) ?? 0;
        }
        $discount = min($discount, $subtotal);
        $total = round($subtotal - $discount + $tax, 2);

        $order = DB::transaction(function () use ($tenant, $data, $subtotal, $discount, $tax, $total, $coupon) {
            $seq = $tenant->orders()->count() + 1001;

            $order = $tenant->orders()->create([
                'dining_table_id' => $data['dining_table_id'] ?? null,
                'user_id' => auth()->id(),
                'order_no' => strtoupper(substr($tenant->slug, 0, 2)) . '-' . $seq,
                'type' => $data['type'],
                'status' => $data['status'] ?? 'pending',
                'customer_name' => $data['customer_name'] ?? null,
                'customer_phone' => $data['customer_phone'] ?? null,
                'delivery_address' => $data['delivery_address'] ?? null,
                'subtotal' => round($subtotal, 2),
                'discount' => round($discount, 2),
                'coupon_code' => $coupon?->code,
                'tax' => round($tax, 2),
                'total' => $total,
                'payment_method' => $data['payment_method'] ?? 'cash',
                'paid_amount' => $data['paid_amount'] ?? $total,
                'split_payments' => $data['split_payments'] ?? null,
                'kot_no' => 'KOT-' . $seq,
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($data['items'] as $item) {
                $addonTotal = collect($item['addons'] ?? [])->sum('price');
                $order->items()->create([
                    'product_id' => $item['product_id'] ?? null,
                    'name' => $item['name'],
                    'variant_name' => $item['variant_name'] ?? null,
                    'addons' => $item['addons'] ?? null,
                    'price' => $item['price'],
                    'qty' => $item['qty'],
                    'tax_percent' => $item['tax_percent'] ?? $tenant->tax_percent,
                    'total' => round(($item['price'] + $addonTotal) * $item['qty'], 2),
                ]);

                // simple stock deduction when product tracks stock
                if (! empty($item['product_id'])) {
                    $tenant->products()->where('id', $item['product_id'])
                        ->whereNotNull('stock_qty')
                        ->decrement('stock_qty', $item['qty']);
                }
            }

            if ($coupon && $order->status !== 'held') {
                $coupon->increment('used_count');
            }

            if ($order->dining_table_id && $order->status !== 'held') {
                $tenant->diningTables()->where('id', $order->dining_table_id)
                    ->update(['status' => 'occupied']);
            }

            // remember customer for CRM later
            if (! empty($data['customer_phone']) && $order->status !== 'held') {
                $customer = $tenant->customers()->firstOrCreate(
                    ['phone' => $data['customer_phone']],
                    ['name' => $data['customer_name'] ?: 'Walk-in', 'address' => $data['delivery_address'] ?? null]
                );
                $customer->increment('total_orders');
                $customer->increment('total_spent', $total);
                $order->update(['customer_id' => $customer->id]);
            }

            return $order;
        });

        $tenant->logActivity('pos', "Order {$order->order_no} ({$order->type}) ₹{$order->total}");

        return response()->json([
            'order_no' => $order->order_no,
            'kot_no' => $order->kot_no,
            'total' => $order->total,
            'status' => $order->status,
            'kot_url' => route('tenant.kot.show', [$tenant, $order]),
        ]);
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

        $data = $request->validate([
            'split_payments' => 'required|array|min:2',
            'split_payments.*.name' => 'nullable|string|max:60',
            'split_payments.*.amount' => 'required|numeric|min:0',
            'split_payments.*.method' => 'nullable|in:cash,upi,card',
        ]);

        $order->update([
            'split_payments' => $data['split_payments'],
            'payment_method' => 'split',
            'paid_amount' => collect($data['split_payments'])->sum('amount'),
        ]);

        return back()->with('success', "Bill {$order->order_no} split between "
            . count($data['split_payments']) . ' people.');
    }

    public function destroyHeld(Tenant $tenant, Order $order)
    {
        abort_unless($order->tenant_id === $tenant->id && $order->status === 'held', 404);
        $order->delete();

        return back()->with('success', 'Held bill removed.');
    }
}
