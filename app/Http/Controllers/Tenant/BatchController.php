<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\ProductBatch;
use App\Models\Tenant;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

// Pharmacy: product batches + computed expiry alerts.
class BatchController extends Controller
{
    public function index(Request $request, Tenant $tenant)
    {
        $batches = $tenant->productBatches()
            ->with(['product', 'supplier'])
            ->when($request->search, fn ($q, $s) => $q->where(fn ($w) =>
                $w->where('batch_no', 'like', "%$s%")
                    ->orWhereHas('product', fn ($p) => $p->where('name', 'like', "%$s%"))))
            // expiry filter is computed from expiry_date, never stored
            ->when($request->expiry === 'expired', fn ($q) => $q->expired())
            ->when($request->expiry === 'expiring_soon', fn ($q) => $q->expiringWithin())
            ->when($request->expiry === 'ok', fn ($q) => $q
                ->whereDate('expiry_date', '>', now()->addDays(ProductBatch::EXPIRING_SOON_DAYS)->toDateString()))
            ->when($request->product_id, fn ($q, $id) => $q->where('product_id', $id))
            ->fefo()->paginate(30)->withQueryString();

        return view('tenant.pharmacy.batches', [
            'tenant' => $tenant,
            'batches' => $batches,
            'products' => $tenant->products()->orderBy('name')
                ->get(['id', 'name', 'price', 'cost_price', 'unit']),
            'suppliers' => $tenant->suppliers()->orderBy('name')->get(['id', 'name']),
            'expiryAlerts' => ProductBatch::expiryAlertsFor($tenant),
            'expiringSoonDays' => ProductBatch::EXPIRING_SOON_DAYS,
        ]);
    }

    public function store(Request $request, Tenant $tenant)
    {
        $data = $request->validate([
            'product_id' => ['required', Rule::exists('products', 'id')->where('tenant_id', $tenant->id)],
            'supplier_id' => ['nullable', Rule::exists('suppliers', 'id')->where('tenant_id', $tenant->id)],
            'batch_no' => 'required|string|max:60',
            'mfg_date' => 'nullable|date|before_or_equal:today',
            // an already-expired lot can be recorded (to write it
            // off), but expiry must still be after manufacture
            // (checked below - after:mfg_date breaks when mfg is blank)
            'expiry_date' => 'required|date',
            'qty' => 'required|integer|min:0|max:1000000',
            'mrp' => 'nullable|numeric|min:0|max:1000000',
            'cost_price' => 'nullable|numeric|min:0|max:1000000',
            'notes' => 'nullable|string|max:200',
        ]);

        if (! empty($data['mfg_date']) && $data['expiry_date'] <= $data['mfg_date']) {
            return back()->withInput()
                ->withErrors(['expiry_date' => 'Expiry date must be after the manufacture date.']);
        }

        $product = $tenant->products()->findOrFail($data['product_id']);
        $data['mrp'] = $data['mrp'] ?? $product->price;
        $data['cost_price'] = $data['cost_price'] ?? $product->cost_price ?? 0;

        // same product + batch no = same lot arriving again: top the
        // qty up instead of creating a duplicate row (unique index)
        $batch = $tenant->productBatches()->firstOrNew([
            'product_id' => $data['product_id'],
            'batch_no' => $data['batch_no'],
        ]);
        $isNew = ! $batch->exists;
        if (! $isNew) {
            // blank fields on a top-up keep the lot's recorded values
            foreach (['supplier_id', 'mfg_date', 'notes'] as $field) {
                $data[$field] ??= $batch->{$field};
            }
        }
        $batch->fill($data);
        if (! $isNew) {
            $batch->qty = (int) $batch->getOriginal('qty') + (int) $data['qty'];
        }
        $batch->save();

        $tenant->logActivity('pharmacy',
            "Batch {$batch->batch_no} ({$product->name}) " . ($isNew ? 'added' : 'topped up')
            . ", expires {$batch->expiry_date->format('d M Y')}");

        return back()->with('success',
            "Batch {$batch->batch_no} for {$product->name} saved ({$batch->qty} in stock, expires "
            . $batch->expiry_date->format('d M Y') . ').');
    }

    public function destroy(Tenant $tenant, ProductBatch $batch)
    {
        abort_unless($batch->tenant_id === $tenant->id, 404);

        // a batch already referenced by a prescription is history:
        // keep the row so the dispensed record stays traceable
        if ($batch->prescriptionItems()->exists()) {
            return back()->with('error',
                "Batch {$batch->batch_no} is linked to a prescription and cannot be deleted.");
        }

        $label = "{$batch->batch_no} ({$batch->product?->name})";
        $batch->delete();
        $tenant->logActivity('pharmacy', "Batch {$label} deleted");

        return back()->with('success', "Batch {$label} deleted.");
    }
}
