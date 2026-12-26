<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Tenant;
use App\Support\OrderEffects;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

// Modules 19 + 20: KOT tickets and kitchen display board
class KitchenController extends Controller
{
    // kitchen board: pending -> preparing -> ready columns
    public function board(Tenant $tenant)
    {
        $orders = $tenant->orders()->with(['items', 'table'])
            ->whereIn('status', ['pending', 'preparing', 'ready'])
            ->oldest()->get();

        return view('tenant.kitchen.board', [
            'tenant' => $tenant,
            'columns' => [
                'pending' => $orders->where('status', 'pending'),
                'preparing' => $orders->where('status', 'preparing'),
                'ready' => $orders->where('status', 'ready'),
            ],
        ]);
    }

    public function updateStatus(Request $request, Tenant $tenant, Order $order)
    {
        abort_unless($order->tenant_id === $tenant->id, 404);

        $data = $request->validate([
            'status' => 'required|in:pending,preparing,ready,served,completed,cancelled',
        ]);

        DB::transaction(function () use ($order, $data) {
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            $from = $order->status;
            $to = $data['status'];

            if ($to === 'cancelled' && $from !== 'cancelled') {
                // restore stock (incl. combo/recipe), coupon use,
                // customer totals, loyalty points and void payments.
                // Held bills never applied effects, so this is a
                // no-op for them.
                OrderEffects::reverse($order);
            } elseif ($to !== 'cancelled' && in_array($from, ['held', 'cancelled'], true)) {
                // resuming a held bill (or un-cancelling) through the
                // existing kitchen route applies the effects now
                OrderEffects::apply($order);
            }

            $order->update([
                'status' => $to,
                'completed_at' => in_array($to, ['served', 'completed'], true) ? now() : null,
            ]);

            // table becomes free once food is served/completed/cancelled
            if ($order->dining_table_id
                && in_array($to, ['served', 'completed', 'cancelled'], true)) {
                $order->table?->update(['status' => 'free']);
            }
        });

        return back()->with('success', "{$order->order_no} is now {$data['status']}.");
    }

    // 19: printable KOT slip for one order
    public function kot(Tenant $tenant, Order $order)
    {
        abort_unless($order->tenant_id === $tenant->id, 404);

        return view('tenant.kitchen.kot', [
            'tenant' => $tenant,
            'order' => $order->load(['items', 'table']),
        ]);
    }

    // all recent KOTs
    public function kots(Tenant $tenant)
    {
        return view('tenant.kitchen.kots', [
            'tenant' => $tenant,
            'orders' => $tenant->orders()->with(['items', 'table'])
                ->whereNotNull('kot_no')->where('status', '!=', 'held')
                ->latest()->paginate(20),
        ]);
    }
}
