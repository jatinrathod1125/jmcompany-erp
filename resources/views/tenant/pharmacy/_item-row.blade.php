<div data-item-row class="rounded-xl border border-slate-200 bg-slate-50/60 p-3">
    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <div><label class="label">Product</label>
            <select name="items[{{ $i }}][product_id]" data-product-select class="input">
                <option value="">— type name instead —</option>
                @foreach($products as $product)
                    <option value="{{ $product->id }}"
                            data-name="{{ $product->name }}" data-price="{{ $product->price }}" data-unit="{{ $product->unit }}"
                            @selected(($oldItem['product_id'] ?? null) == $product->id)>
                        {{ $product->name }} · ₹{{ number_format($product->price) }}
                    </option>
                @endforeach
            </select></div>
        <div><label class="label">Medicine name</label>
            <input name="items[{{ $i }}][name]" data-item-name value="{{ $oldItem['name'] ?? '' }}"
                   class="input" placeholder="e.g. Paracetamol 500mg"></div>
        <div><label class="label">Batch (earliest expiry first)</label>
            <select name="items[{{ $i }}][product_batch_id]" class="input">
                <option value="">— no batch —</option>
                @foreach($batches as $batch)
                    <option value="{{ $batch->id }}" @selected(($oldItem['product_batch_id'] ?? null) == $batch->id)>
                        {{ $batch->product?->name }} · {{ $batch->batch_no }} · exp {{ $batch->expiry_date->format('M Y') }} · {{ $batch->qty }} left
                    </option>
                @endforeach
            </select></div>
        <div class="grid grid-cols-3 gap-2">
            <div><label class="label">Qty *</label>
                <input name="items[{{ $i }}][qty]" type="number" min="1" required
                       value="{{ $oldItem['qty'] ?? 1 }}" class="input tabular-nums"></div>
            <div><label class="label">Unit</label>
                <input name="items[{{ $i }}][unit]" data-item-unit value="{{ $oldItem['unit'] ?? '' }}"
                       class="input" placeholder="strip"></div>
            <div><label class="label">Price ₹</label>
                <input name="items[{{ $i }}][price]" data-item-price type="number" step="0.01" min="0"
                       value="{{ $oldItem['price'] ?? '' }}" class="input tabular-nums" placeholder="MRP"></div>
        </div>
        <div><label class="label">Dosage</label>
            <input name="items[{{ $i }}][dosage]" value="{{ $oldItem['dosage'] ?? '' }}"
                   class="input" placeholder="1-0-1 after food"></div>
        <div><label class="label">Duration (days)</label>
            <input name="items[{{ $i }}][duration_days]" type="number" min="1" max="365"
                   value="{{ $oldItem['duration_days'] ?? '' }}" class="input tabular-nums"></div>
        <div class="sm:col-span-2"><label class="label">Instructions</label>
            <input name="items[{{ $i }}][instructions]" value="{{ $oldItem['instructions'] ?? '' }}"
                   class="input" placeholder="Before food, complete the course..."></div>
    </div>
    <div class="mt-2 text-right">
        <button type="button" data-remove-item
                class="inline-flex min-h-[44px] items-center px-2 text-sm font-semibold text-rose-600 hover:text-rose-700">
            Remove medicine
        </button>
    </div>
</div>
