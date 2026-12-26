<?php
namespace App\Http\Controllers\Tenant;
use App\Http\Controllers\Controller;
use App\Models\PurchaseOrder;
use App\Models\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PurchaseController extends Controller
{
    // 44: purchase orders list
    public function index(Tenant $tenant)
    {
        return view('tenant.purchases.index', [
            'tenant' => $tenant,
            'orders' => $tenant->purchaseOrders()->with(['supplier','items'])->latest()->get(),
        ]);
    }

    public function create(Tenant $tenant)
    {
        return view('tenant.purchases.create', [
            'tenant' => $tenant,
            'suppliers' => $tenant->suppliers()->where('is_active', true)->orderBy('name')->get(),
            'products' => $tenant->products()->orderBy('name')->get(),
        ]);
    }

    public function store(Tenant $tenant, Request $request)
    {
        $data = $request->validate([
            'supplier_id' => 'required|integer', 'expected_date' => 'nullable|date',
            'notes' => 'nullable|string|max:255',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|integer',
            'items.*.qty' => 'required|integer|min:1',
            'items.*.cost_price' => 'required|numeric|min:0',
        ]);
        $supplier = $tenant->suppliers()->findOrFail($data['supplier_id']);

        $po = DB::transaction(function () use ($tenant, $supplier, $data) {
            $po = $tenant->purchaseOrders()->create([
                'supplier_id' => $supplier->id,
                'po_no' => 'PO-' . (1001 + $tenant->purchaseOrders()->count()),
                'status' => 'ordered', 'expected_date' => $data['expected_date'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);
            $total = 0;
            foreach ($data['items'] as $row) {
                $product = $tenant->products()->findOrFail($row['product_id']);
                $po->items()->create([
                    'product_id' => $product->id, 'name' => $product->name,
                    'qty' => $row['qty'], 'cost_price' => $row['cost_price'],
                ]);
                $total += $row['qty'] * $row['cost_price'];
            }
            $po->update(['total' => $total]); // total always from server rows
            return $po;
        });
        $tenant->logActivity('purchase', "Purchase order {$po->po_no} created for {$supplier->name}");
        return redirect()->route('tenant.purchases.show', [$tenant, $po])->with('success', "PO {$po->po_no} created.");
    }

    public function show(Tenant $tenant, PurchaseOrder $purchase)
    {
        abort_unless($purchase->tenant_id === $tenant->id, 404);
        return view('tenant.purchases.show', [
            'tenant' => $tenant, 'po' => $purchase->load(['supplier','items.product']),
        ]);
    }

    // 45: goods received - stock goes up, movement logged.
    // "received" input is the qty arriving in THIS delivery; it is
    // added to received_qty and capped at the ordered qty, so a PO
    // can be received in parts (partially_received) but never over.
    public function receive(Tenant $tenant, Request $request, PurchaseOrder $purchase)
    {
        abort_unless($purchase->tenant_id === $tenant->id, 404);
        if ($purchase->status === 'cancelled') {
            return back()->with('error', 'A cancelled purchase order cannot be received.');
        }
        if ($purchase->status === 'received') {
            return back()->with('error', 'Already received.');
        }
        $data = $request->validate(['received' => 'nullable|array', 'received.*' => 'nullable|integer|min:0']);

        $result = DB::transaction(function () use ($tenant, $purchase, $data) {
            $purchase = PurchaseOrder::whereKey($purchase->id)->lockForUpdate()->firstOrFail();
            if (in_array($purchase->status, ['cancelled', 'received'], true)) {
                return ['error' => 'This purchase order can no longer be received.'];
            }

            $receivedNow = 0;
            foreach ($purchase->items()->lockForUpdate()->get() as $item) {
                $remaining = max(0, (int) $item->qty - (int) $item->received_qty);
                // no input for a line = receive everything still due
                $qty = array_key_exists($item->id, $data['received'] ?? [])
                    ? (int) ($data['received'][$item->id] ?? 0)
                    : $remaining;
                $qty = min(max($qty, 0), $remaining);
                if ($qty <= 0) {
                    continue;
                }

                $item->update(['received_qty' => (int) $item->received_qty + $qty]);
                $receivedNow += $qty;

                if ($item->product_id) {
                    $product = $tenant->products()->whereKey($item->product_id)
                        ->lockForUpdate()->first();
                    if ($product) {
                        $product->stock_qty = (int) ($product->stock_qty ?? 0) + $qty;
                        $product->cost_price = $item->cost_price;
                        $product->save();
                        $tenant->stockMovements()->create([
                            'product_id' => $product->id, 'user_id' => auth()->id(), 'type' => 'purchase',
                            'qty' => $qty, 'balance_after' => $product->stock_qty,
                            'reason' => "Goods received {$purchase->po_no}",
                        ]);
                    }
                }
            }

            if ($receivedNow <= 0) {
                return ['error' => 'Nothing to receive - enter a quantity first.'];
            }

            $items = $purchase->items()->get();
            $fullyReceived = $items->every(fn ($i) => (int) $i->received_qty >= (int) $i->qty);
            $purchase->update([
                'status' => $fullyReceived ? 'received' : 'partially_received',
                'received_at' => $fullyReceived ? now() : $purchase->received_at,
            ]);

            return ['status' => $purchase->status];
        });

        if (! empty($result['error'])) {
            return back()->with('error', $result['error']);
        }
        $tenant->logActivity('purchase', "Goods received for {$purchase->po_no}");
        return back()->with('success', $result['status'] === 'received'
            ? 'Goods received, stock updated ✅'
            : 'Partial goods received, stock updated. Balance is still due.');
    }

    public function cancel(Tenant $tenant, PurchaseOrder $purchase)
    {
        abort_unless($purchase->tenant_id === $tenant->id, 404);
        abort_if($purchase->status === 'received', 422, 'Received PO cannot be cancelled.');
        if ($purchase->status === 'cancelled') {
            return back()->with('error', 'Purchase order is already cancelled.');
        }
        // cancelling a partially received PO only cancels the balance
        // still due; stock already received stays in inventory
        $purchase->update(['status' => 'cancelled']);
        return back()->with('success', 'Purchase order cancelled.');
    }
}
