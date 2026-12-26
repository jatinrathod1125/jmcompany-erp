<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Prescription;
use App\Models\ProductBatch;
use App\Models\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

// Pharmacy: prescriptions, uploaded scans, dispensing status.
class PrescriptionController extends Controller
{
    public function index(Request $request, Tenant $tenant)
    {
        $prescriptions = $tenant->prescriptions()
            ->with(['customer', 'items'])
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->search, fn ($q, $s) => $q->where(fn ($w) =>
                $w->where('prescription_no', 'like', "%$s%")
                    ->orWhere('patient_name', 'like', "%$s%")
                    ->orWhere('patient_phone', 'like', "%$s%")
                    ->orWhere('doctor_name', 'like', "%$s%")))
            ->latest()->paginate(20)->withQueryString();

        return view('tenant.pharmacy.prescriptions', [
            'tenant' => $tenant,
            'prescriptions' => $prescriptions,
            'statuses' => Prescription::STATUSES,
            'stats' => [
                'pending' => $tenant->prescriptions()->where('status', 'pending')->count(),
                'ready' => $tenant->prescriptions()->where('status', 'ready')->count(),
                'dispensed_today' => $tenant->prescriptions()
                    ->where('status', 'dispensed')
                    ->whereDate('dispensed_at', now()->toDateString())->count(),
                'total' => $tenant->prescriptions()->count(),
            ],
            // computed expiry alerts, so the counter sees them here too
            'expiryAlerts' => ProductBatch::expiryAlertsFor($tenant),
        ]);
    }

    public function create(Tenant $tenant)
    {
        return view('tenant.pharmacy.prescription-create', [
            'tenant' => $tenant,
            'customers' => $tenant->customers()->orderBy('name')
                ->get(['id', 'name', 'phone']),
            'products' => $tenant->products()->orderBy('name')
                ->get(['id', 'name', 'price', 'unit', 'stock_qty']),
            // FEFO: earliest expiry first, expired lots never offered
            'batches' => $tenant->productBatches()->inStock()
                ->whereDate('expiry_date', '>=', now()->toDateString())
                ->with('product:id,name')->fefo()->get(),
        ]);
    }

    public function store(Request $request, Tenant $tenant)
    {
        $data = $request->validate([
            'customer_id' => ['nullable', Rule::exists('customers', 'id')->where('tenant_id', $tenant->id)],
            'patient_name' => 'required|string|max:100',
            'patient_phone' => 'nullable|string|max:20',
            'patient_age' => 'nullable|integer|min:0|max:150',
            'patient_gender' => 'nullable|in:male,female,other',
            'doctor_name' => 'nullable|string|max:100',
            'doctor_reg_no' => 'nullable|string|max:60',
            'prescribed_on' => 'nullable|date|before_or_equal:today',
            'notes' => 'nullable|string|max:500',
            // prescription scan: photo or PDF, public disk (see below)
            'prescription_file' => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:5120',
            'file' => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:5120',
            'items' => 'required|array|min:1|max:50',
            'items.*.product_id' => ['nullable', Rule::exists('products', 'id')->where('tenant_id', $tenant->id)],
            'items.*.product_batch_id' => ['nullable', Rule::exists('product_batches', 'id')->where('tenant_id', $tenant->id)],
            'items.*.name' => 'nullable|string|max:150',
            'items.*.dosage' => 'nullable|string|max:60',
            'items.*.duration_days' => 'nullable|integer|min:1|max:365',
            'items.*.qty' => 'required|integer|min:1|max:10000',
            'items.*.unit' => 'nullable|string|max:20',
            'items.*.instructions' => 'nullable|string|max:200',
            'items.*.price' => 'nullable|numeric|min:0|max:1000000',
        ]);

        $items = $this->resolveItems($tenant, $data['items']);
        unset($data['items'], $data['prescription_file'], $data['file']);

        // store the scan on the public disk, same as logos/product
        // images; served via asset('storage/prescriptions/...').
        // Stored only after validation passes, removed again if the
        // database write fails so no orphan files pile up.
        $upload = $request->file('prescription_file') ?? $request->file('file');
        $filePath = $upload?->store('prescriptions', 'public');

        try {
            $prescription = DB::transaction(function () use ($tenant, $data, $items, $filePath) {
                $prescription = $tenant->prescriptions()->create($data + [
                    'user_id' => auth()->id(),
                    'prescription_no' => $this->nextPrescriptionNo($tenant),
                    'prescribed_on' => $data['prescribed_on'] ?? now()->toDateString(),
                    'file_path' => $filePath,
                    'status' => 'pending',
                ]);
                foreach ($items as $item) {
                    $prescription->items()->create($item + ['tenant_id' => $tenant->id]);
                }

                return $prescription;
            });
        } catch (\Throwable $e) {
            if ($filePath) Storage::disk('public')->delete($filePath);
            throw $e;
        }

        $tenant->logActivity('pharmacy',
            "Prescription {$prescription->prescription_no} added for {$prescription->patient_name}");

        return redirect()->route('tenant.prescriptions.show', [$tenant, $prescription])
            ->with('success', "Prescription {$prescription->prescription_no} saved.");
    }

    public function show(Tenant $tenant, Prescription $prescription)
    {
        abort_unless($prescription->tenant_id === $tenant->id, 404);
        $prescription->load(['customer', 'user', 'items.product', 'items.batch']);

        return view('tenant.pharmacy.prescription-show', [
            'tenant' => $tenant,
            'prescription' => $prescription,
            'nextStatuses' => Prescription::TRANSITIONS[$prescription->status] ?? [],
        ]);
    }

    /**
     * Status move (pending -> ready -> dispensed / cancelled).
     * Dispensing is the stock event: batch qty (and tracked product
     * stock) is deducted in the same transaction, expired or short
     * batches block the move, and dispensed is terminal so stock
     * can never be deducted twice.
     */
    public function updateStatus(Request $request, Tenant $tenant, Prescription $prescription)
    {
        abort_unless($prescription->tenant_id === $tenant->id, 404);
        $data = $request->validate([
            'status' => ['required', Rule::in(Prescription::STATUSES)],
        ]);

        if (! $prescription->canTransitionTo($data['status'])) {
            return back()->with('error',
                "Prescription {$prescription->prescription_no} is {$prescription->status} and cannot become {$data['status']}.");
        }

        $error = DB::transaction(function () use ($tenant, $prescription, $data) {
            // re-read locked: two counters must not dispense twice
            $prescription = $tenant->prescriptions()->whereKey($prescription->id)
                ->lockForUpdate()->firstOrFail();
            if (! $prescription->canTransitionTo($data['status'])) {
                return "Prescription {$prescription->prescription_no} is {$prescription->status} and cannot become {$data['status']}.";
            }

            if ($data['status'] === 'dispensed') {
                $shortage = $this->deductStock($tenant, $prescription);
                if ($shortage) return $shortage;
                $prescription->dispensed_at = now();
            }
            $prescription->status = $data['status'];
            $prescription->save();

            return null;
        });

        if ($error) return back()->with('error', $error);

        $tenant->logActivity('pharmacy',
            "Prescription {$prescription->prescription_no} marked {$data['status']}");

        return back()->with('success',
            "Prescription {$prescription->prescription_no} marked {$data['status']}.");
    }

    /**
     * Deduct dispensed qty from the chosen batches + product stock.
     * Returns an error string (and deducts nothing) when a chosen
     * batch is expired or short. Lines without a batch only deduct
     * tracked product stock, floored at zero.
     */
    private function deductStock(Tenant $tenant, Prescription $prescription): ?string
    {
        $items = $prescription->items()->get();

        // check every batch line before touching any stock
        $batches = [];
        foreach ($items as $item) {
            if (! $item->product_batch_id) continue;
            $batch = $tenant->productBatches()->whereKey($item->product_batch_id)
                ->lockForUpdate()->first();
            if (! $batch) return "Batch for {$item->name} no longer exists.";
            if ($batch->is_expired) {
                return "Batch {$batch->batch_no} ({$item->name}) expired on "
                    . $batch->expiry_date->format('d M Y') . ' - pick another batch.';
            }
            // same batch on two lines: the combined qty must fit
            $needed = ($batches[$batch->id]['needed'] ?? 0) + $item->qty;
            if ($needed > $batch->qty) {
                return "Only {$batch->qty} left in batch {$batch->batch_no} ({$item->name}), need {$needed}.";
            }
            $batches[$batch->id] = ['batch' => $batch, 'needed' => $needed];
        }

        foreach ($batches as $row) {
            $row['batch']->decrement('qty', $row['needed']);
        }

        foreach ($items as $item) {
            if (! $item->product_id) continue;
            $product = $tenant->products()->whereKey($item->product_id)
                ->lockForUpdate()->first();
            if (! $product || $product->stock_qty === null) continue;
            $product->stock_qty = max(0, $product->stock_qty - $item->qty);
            $product->save();
            $tenant->stockMovements()->create([
                'product_id' => $product->id, 'user_id' => auth()->id(),
                'type' => 'out', 'qty' => -$item->qty,
                'balance_after' => $product->stock_qty,
                'reason' => "Prescription {$prescription->prescription_no} dispensed",
            ]);
        }

        return null;
    }

    /**
     * Normalise medicine lines: name/price snapshot from the product
     * when not typed, and a batch must belong to the line's product.
     */
    private function resolveItems(Tenant $tenant, array $rows): array
    {
        $products = $tenant->products()
            ->whereIn('id', collect($rows)->pluck('product_id')->filter())
            ->get()->keyBy('id');
        $batches = $tenant->productBatches()
            ->whereIn('id', collect($rows)->pluck('product_batch_id')->filter())
            ->get()->keyBy('id');

        return collect($rows)->map(function ($row, $i) use ($products, $batches) {
            $product = isset($row['product_id']) ? $products->get($row['product_id']) : null;
            $batch = isset($row['product_batch_id']) ? $batches->get($row['product_batch_id']) : null;

            if ($batch && $product && $batch->product_id !== $product->id) {
                throw ValidationException::withMessages([
                    "items.$i.product_batch_id" => "Batch {$batch->batch_no} is not a batch of {$product->name}.",
                ]);
            }
            // batch alone identifies the product too
            $product ??= $batch?->product;
            $name = trim($row['name'] ?? '') ?: $product?->name;
            if (! $name) {
                throw ValidationException::withMessages([
                    "items.$i.name" => 'Enter the medicine name or pick a product.',
                ]);
            }

            return [
                'product_id' => $product?->id,
                'product_batch_id' => $batch?->id,
                'name' => $name,
                'dosage' => $row['dosage'] ?? null,
                'duration_days' => $row['duration_days'] ?? null,
                'qty' => (int) $row['qty'],
                'unit' => ($row['unit'] ?? null) ?: $product?->unit,
                'instructions' => $row['instructions'] ?? null,
                'price' => isset($row['price']) && $row['price'] !== ''
                    ? (float) $row['price']
                    : (float) ($batch?->mrp ?: $product?->price ?: 0),
            ];
        })->all();
    }

    private function nextPrescriptionNo(Tenant $tenant): string
    {
        $seq = 1001 + $tenant->prescriptions()->count();
        while ($tenant->prescriptions()->where('prescription_no', 'RX-' . $seq)->exists()) {
            $seq++;
        }

        return 'RX-' . $seq;
    }
}
