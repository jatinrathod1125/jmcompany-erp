<?php
namespace App\Http\Controllers\Tenant;
use App\Http\Controllers\Controller;
use App\Models\BranchStock;
use App\Models\Product;
use App\Models\StockTransfer;
use App\Models\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InventoryController extends Controller
{
    // 41: stock list with search + value summary
    public function index(Tenant $tenant, Request $request)
    {
        $products = $tenant->products()->with('category')
            ->when($request->search, fn ($q) => $q->where('name', 'like', "%{$request->search}%"))
            ->orderBy('name')->get();
        return view('tenant.inventory.index', [
            'tenant' => $tenant, 'products' => $products,
            'stockValue' => $products->sum(fn ($p) => ($p->stock_qty ?? 0) * $p->cost_price),
            'lowCount' => $products->filter(fn ($p) => $p->stock_qty !== null && $p->stock_qty <= $p->low_stock_alert)->count(),
            'movements' => $tenant->stockMovements()->with(['product','user'])->latest()->take(10)->get(),
        ]);
    }

    // 41: manual adjust (+ add / - remove) with movement log
    public function adjust(Tenant $tenant, Request $request, Product $product)
    {
        abort_unless($product->tenant_id === $tenant->id, 404);
        $data = $request->validate(['qty' => 'required|integer|not_in:0', 'reason' => 'nullable|string|max:120']);
        DB::transaction(function () use ($tenant, $product, $data) {
            $product->stock_qty = max(0, ($product->stock_qty ?? 0) + $data['qty']);
            $product->save();
            $tenant->stockMovements()->create([
                'product_id' => $product->id, 'user_id' => auth()->id(),
                'type' => 'adjust', 'qty' => $data['qty'],
                'balance_after' => $product->stock_qty, 'reason' => $data['reason'] ?? 'Manual adjust',
            ]);
        });
        return back()->with('success', "Stock updated: {$product->name} = {$product->stock_qty} {$product->unit}");
    }

    public function updateAlert(Tenant $tenant, Request $request, Product $product)
    {
        abort_unless($product->tenant_id === $tenant->id, 404);
        $product->update($request->validate(['low_stock_alert' => 'required|integer|min:0']));
        return back()->with('success', 'Low stock alert level saved.');
    }

    // 42: low stock alerts, worst first
    public function lowStock(Tenant $tenant)
    {
        $products = $tenant->products()->with('category')
            ->whereNotNull('stock_qty')->get()
            ->filter(fn ($p) => $p->stock_qty <= $p->low_stock_alert)
            ->sortBy('stock_qty')->values();
        return view('tenant.inventory.low-stock', ['tenant' => $tenant, 'products' => $products]);
    }

    // 46: wastage log
    public function wastage(Tenant $tenant)
    {
        return view('tenant.inventory.wastage', [
            'tenant' => $tenant,
            'products' => $tenant->products()->orderBy('name')->get(),
            'logs' => $tenant->wastageLogs()->with('product')->latest()->take(30)->get(),
            'monthLoss' => $tenant->wastageLogs()->whereMonth('created_at', now()->month)->sum('cost_loss'),
        ]);
    }

    public function storeWastage(Tenant $tenant, Request $request)
    {
        $data = $request->validate([
            'product_id' => 'required|integer', 'qty' => 'required|integer|min:1',
            'reason' => 'required|string|max:120',
        ]);
        $product = $tenant->products()->findOrFail($data['product_id']);
        DB::transaction(function () use ($tenant, $product, $data) {
            $qty = min($data['qty'], $product->stock_qty ?? $data['qty']);
            $product->stock_qty = max(0, ($product->stock_qty ?? 0) - $qty);
            $product->save();
            $tenant->wastageLogs()->create([
                'product_id' => $product->id, 'qty' => $qty, 'reason' => $data['reason'],
                'cost_loss' => $qty * $product->cost_price,
            ]);
            $tenant->stockMovements()->create([
                'product_id' => $product->id, 'user_id' => auth()->id(), 'type' => 'wastage',
                'qty' => -$qty, 'balance_after' => $product->stock_qty, 'reason' => $data['reason'],
            ]);
        });
        return back()->with('success', 'Wastage recorded, stock reduced.');
    }

    // 47: branch to branch transfer. Main store stock lives on
    // products.stock_qty; every other branch has a branch_stocks
    // row, so a transfer deducts the source and adds to the target.
    public function transfers(Tenant $tenant)
    {
        return view('tenant.inventory.transfers', [
            'tenant' => $tenant,
            'products' => $tenant->products()->orderBy('name')->get(),
            'transfers' => $tenant->stockTransfers()->with('product')->latest()->take(30)->get(),
            'branchStocks' => $tenant->branchStocks()->with('product')
                ->where('qty', '!=', 0)->orderBy('branch')->get(),
        ]);
    }

    public function storeTransfer(Tenant $tenant, Request $request)
    {
        $data = $request->validate([
            'product_id' => 'required|integer', 'qty' => 'required|integer|min:1',
            'from_branch' => 'required|string|max:60', 'to_branch' => 'required|string|max:60|different:from_branch',
        ]);
        $from = BranchStock::normalizeBranch($data['from_branch']);
        $to = BranchStock::normalizeBranch($data['to_branch']);
        if (strtolower($from) === strtolower($to)) {
            return back()->with('error', 'From and to branch must be different.');
        }

        $result = DB::transaction(function () use ($tenant, $data, $from, $to) {
            $product = $tenant->products()->whereKey($data['product_id'])
                ->lockForUpdate()->firstOrFail();
            $qty = (int) $data['qty'];

            $sourceBalance = BranchStock::isMainBranch($from)
                ? (int) ($product->stock_qty ?? 0)
                : (int) ($tenant->branchStocks()
                    ->where('product_id', $product->id)->whereRaw('LOWER(branch) = ?', [strtolower($from)])
                    ->lockForUpdate()->value('qty') ?? 0);
            if ($sourceBalance < $qty) {
                return ['error' => "Only {$sourceBalance} {$product->unit} at {$from}."];
            }

            $mainDelta = 0;
            if (BranchStock::isMainBranch($from)) {
                $product->stock_qty = (int) ($product->stock_qty ?? 0) - $qty;
                $mainDelta -= $qty;
            } else {
                $this->adjustBranchStock($tenant, $product->id, $from, -$qty);
            }
            if (BranchStock::isMainBranch($to)) {
                $product->stock_qty = (int) ($product->stock_qty ?? 0) + $qty;
                $mainDelta += $qty;
            } else {
                $this->adjustBranchStock($tenant, $product->id, $to, $qty);
            }
            $product->save();

            $tenant->stockTransfers()->create([
                'product_id' => $product->id, 'qty' => $qty,
                'from_branch' => $from, 'to_branch' => $to, 'status' => 'completed',
            ]);
            $tenant->stockMovements()->create([
                'product_id' => $product->id, 'user_id' => auth()->id(), 'type' => 'transfer',
                'qty' => $mainDelta, 'balance_after' => $product->stock_qty,
                'reason' => "{$from} → {$to}",
            ]);

            return [];
        });

        if (! empty($result['error'])) {
            return back()->with('error', $result['error']);
        }
        return back()->with('success', 'Stock transferred.');
    }

    /**
     * Reverse a transfer (stock goes back to the source branch).
     * Needs a route (none exists yet):
     *   DELETE /stock-transfers/{transfer} -> InventoryController@destroyTransfer
     *   name tenant.transfers.destroy, permission inventory.manage
     */
    public function destroyTransfer(Tenant $tenant, StockTransfer $transfer)
    {
        abort_unless($transfer->tenant_id === $tenant->id, 404);
        if ($transfer->status === 'reversed') {
            return back()->with('error', 'This transfer was already reversed.');
        }

        $result = DB::transaction(function () use ($tenant, $transfer) {
            $transfer = StockTransfer::whereKey($transfer->id)->lockForUpdate()->firstOrFail();
            if ($transfer->status === 'reversed') {
                return ['error' => 'This transfer was already reversed.'];
            }
            $product = $tenant->products()->whereKey($transfer->product_id)
                ->lockForUpdate()->firstOrFail();
            $qty = (int) $transfer->qty;
            $from = $transfer->from_branch;
            $to = $transfer->to_branch;

            // the receiving branch must still hold the stock
            $targetBalance = BranchStock::isMainBranch($to)
                ? (int) ($product->stock_qty ?? 0)
                : (int) ($tenant->branchStocks()
                    ->where('product_id', $product->id)->whereRaw('LOWER(branch) = ?', [strtolower($to)])
                    ->lockForUpdate()->value('qty') ?? 0);
            if ($targetBalance < $qty) {
                return ['error' => "Only {$targetBalance} {$product->unit} left at {$to}, cannot reverse."];
            }

            $mainDelta = 0;
            if (BranchStock::isMainBranch($to)) {
                $product->stock_qty = (int) ($product->stock_qty ?? 0) - $qty;
                $mainDelta -= $qty;
            } else {
                $this->adjustBranchStock($tenant, $product->id, $to, -$qty);
            }
            if (BranchStock::isMainBranch($from)) {
                $product->stock_qty = (int) ($product->stock_qty ?? 0) + $qty;
                $mainDelta += $qty;
            } else {
                $this->adjustBranchStock($tenant, $product->id, $from, $qty);
            }
            $product->save();

            $transfer->update(['status' => 'reversed']);
            $tenant->stockMovements()->create([
                'product_id' => $product->id, 'user_id' => auth()->id(), 'type' => 'transfer',
                'qty' => $mainDelta, 'balance_after' => $product->stock_qty,
                'reason' => "Transfer reversed: {$to} → {$from}",
            ]);

            return [];
        });

        if (! empty($result['error'])) {
            return back()->with('error', $result['error']);
        }
        return back()->with('success', 'Transfer reversed, stock moved back.');
    }

    private function adjustBranchStock(Tenant $tenant, int $productId, string $branch, int $delta): void
    {
        $row = $tenant->branchStocks()
            ->where('product_id', $productId)->whereRaw('LOWER(branch) = ?', [strtolower($branch)])
            ->lockForUpdate()->first();
        if (! $row) {
            $row = $tenant->branchStocks()->create([
                'product_id' => $productId, 'branch' => $branch, 'qty' => 0,
            ]);
        }
        $row->qty = max(0, (int) $row->qty + $delta);
        $row->save();
    }

    // 48: printable barcode labels (JsBarcode Code128 in browser)
    public function barcode(Tenant $tenant)
    {
        $products = $tenant->products()->orderBy('name')->get()->each(function ($p) {
            if (! $p->barcode) { // give every product a code once
                $p->barcode = 'JM' . str_pad($p->tenant_id, 3, '0', STR_PAD_LEFT) . str_pad($p->id, 6, '0', STR_PAD_LEFT);
                $p->save();
            }
        });
        return view('tenant.inventory.barcode', ['tenant' => $tenant, 'products' => $products]);
    }
}
