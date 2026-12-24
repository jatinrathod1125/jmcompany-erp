<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Tenant;
use Illuminate\Http\Request;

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

        $order->update($data + [
            'completed_at' => in_array($data['status'], ['served', 'completed']) ? now() : null,
        ]);

        // table becomes free once food is served/completed
        if ($order->dining_table_id && in_array($data['status'], ['served', 'completed', 'cancelled'])) {
            $order->table?->update(['status' => 'free']);
        }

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
