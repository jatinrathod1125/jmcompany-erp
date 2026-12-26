@extends('layouts.tenant')
@section('title', 'Batches & Expiry')
@section('heading', 'Batches & Expiry')
@section('content')
@php
    $expiryBadge = ['expired' => 'badge-red', 'expiring_soon' => 'badge-amber', 'ok' => 'badge-green'];
    $expiryLabel = ['expired' => 'Expired', 'expiring_soon' => 'Expiring soon', 'ok' => 'OK'];
@endphp

<div class="flex flex-wrap items-end justify-between gap-3">
    <div>
        <h2 class="page-title">Product batches &amp; expiry</h2>
        <p class="mt-1 text-sm text-slate-500">Earliest expiry first (FEFO). Alerts are computed from expiry dates, so they are always up to date.</p>
    </div>
    <a href="{{ route('tenant.prescriptions.index', $tenant) }}" class="btn-secondary min-h-[44px]">
        @include('partials.icon', ['name' => 'document', 'class' => 'h-4 w-4']) Prescriptions
    </a>
</div>

<div class="grid grid-cols-2 gap-4 mt-5 lg:grid-cols-4">
    <div class="card p-5"><p class="kpi-label">Expired batches</p>
        <p class="kpi-value !text-rose-600">{{ $expiryAlerts['expired_count'] }}</p>
        <p class="text-xs text-slate-500">₹{{ number_format($expiryAlerts['expired_value']) }} at cost — remove / return</p></div>
    <div class="card p-5"><p class="kpi-label">Expiring in 30 days</p>
        <p class="kpi-value !text-amber-600">{{ $expiryAlerts['expiring_30_count'] }}</p>
        <p class="text-xs text-slate-500">Dispense these first</p></div>
    <div class="card p-5"><p class="kpi-label">Expiring in {{ $expiringSoonDays }} days</p>
        <p class="kpi-value">{{ $expiryAlerts['expiring_soon_count'] }}</p>
        <p class="text-xs text-slate-500">₹{{ number_format($expiryAlerts['expiring_soon_value']) }} at cost</p></div>
    <div class="card p-5"><p class="kpi-label">Batches listed</p>
        <p class="kpi-value">{{ $batches->total() }}</p>
        <p class="text-xs text-slate-500">With current filter</p></div>
</div>

@if($errors->any())
    <div class="mt-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
        <ul class="list-inside list-disc">
            @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
        </ul>
    </div>
@endif

<div class="grid lg:grid-cols-3 gap-5 mt-5 items-start">
    @if(auth()->user()->hasPermission('pharmacy.manage'))
    <form method="POST" action="{{ route('tenant.batches.store', $tenant) }}" class="card p-5">
        @csrf
        <h3 class="section-title">Add batch</h3>
        <p class="mt-1 text-sm text-slate-500">Same product + batch no tops up the existing lot.</p>
        <div class="mt-4 space-y-3">
            <div><label class="label">Product *</label>
                <select name="product_id" required class="input">
                    <option value="">— select product —</option>
                    @foreach($products as $product)
                        <option value="{{ $product->id }}" @selected(old('product_id') == $product->id)>{{ $product->name }}</option>
                    @endforeach
                </select></div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="label">Batch no *</label>
                    <input name="batch_no" required value="{{ old('batch_no') }}" class="input" placeholder="e.g. B24081"></div>
                <div><label class="label">Qty *</label>
                    <input name="qty" type="number" min="0" required value="{{ old('qty') }}" class="input tabular-nums"></div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="label">Mfg date</label>
                    <input name="mfg_date" type="date" max="{{ now()->toDateString() }}" value="{{ old('mfg_date') }}" class="input"></div>
                <div><label class="label">Expiry date *</label>
                    <input name="expiry_date" type="date" required value="{{ old('expiry_date') }}" class="input"></div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="label">MRP ₹</label>
                    <input name="mrp" type="number" step="0.01" min="0" value="{{ old('mrp') }}" class="input tabular-nums" placeholder="Product price"></div>
                <div><label class="label">Cost ₹</label>
                    <input name="cost_price" type="number" step="0.01" min="0" value="{{ old('cost_price') }}" class="input tabular-nums" placeholder="Product cost"></div>
            </div>
            <div><label class="label">Supplier</label>
                <select name="supplier_id" class="input">
                    <option value="">— none —</option>
                    @foreach($suppliers as $supplier)
                        <option value="{{ $supplier->id }}" @selected(old('supplier_id') == $supplier->id)>{{ $supplier->name }}</option>
                    @endforeach
                </select></div>
            <div><label class="label">Notes</label>
                <input name="notes" value="{{ old('notes') }}" class="input" placeholder="Cold-chain, return pending..."></div>
        </div>
        <button class="btn-primary mt-4 min-h-[44px] w-full">
            @include('partials.icon', ['name' => 'plus', 'class' => 'h-4 w-4']) Save Batch
        </button>
    </form>
    @endif

    <div class="card lg:col-span-2 overflow-hidden">
        <form method="GET" class="flex flex-wrap gap-2 p-4 border-b border-slate-100">
            <input name="search" value="{{ request('search') }}" class="input flex-1 min-w-[160px]"
                   placeholder="Product / batch no search">
            <select name="expiry" class="input !w-full sm:!w-48" onchange="this.form.submit()">
                <option value="">All expiry</option>
                <option value="expired" @selected(request('expiry') === 'expired')>Expired</option>
                <option value="expiring_soon" @selected(request('expiry') === 'expiring_soon')>Expiring in {{ $expiringSoonDays }} days</option>
                <option value="ok" @selected(request('expiry') === 'ok')>Healthy</option>
            </select>
            <button class="btn-secondary min-h-[44px]">@include('partials.icon', ['name' => 'search', 'class' => 'h-4 w-4']) Search</button>
        </form>
        <div class="overflow-x-auto"><table class="w-full text-sm min-w-[720px]">
            <thead><tr>
                <th class="th">Product / batch</th><th class="th">Expiry</th><th class="th">Alert</th>
                <th class="th text-right">Qty</th><th class="th text-right">MRP</th>
                <th class="th text-right">Value at cost</th><th class="th text-right">Action</th></tr></thead>
            <tbody>
            @forelse($batches as $batch)
                <tr class="hover:bg-slate-50">
                    <td class="td"><span class="font-semibold text-slate-900">{{ $batch->product?->name }}</span>
                        <span class="block text-xs text-slate-400">Batch {{ $batch->batch_no }}
                            @if($batch->supplier) · {{ $batch->supplier->name }} @endif
                            @if($batch->mfg_date) · mfg {{ $batch->mfg_date->format('M Y') }} @endif</span></td>
                    <td class="td">{{ $batch->expiry_date->format('d M Y') }}
                        <span class="block text-xs text-slate-400">
                            @if($batch->days_to_expiry < 0) {{ abs($batch->days_to_expiry) }} days ago
                            @elseif($batch->days_to_expiry === 0) expires today
                            @else in {{ $batch->days_to_expiry }} days @endif
                        </span></td>
                    <td class="td"><span class="{{ $expiryBadge[$batch->expiry_status] }}">{{ $expiryLabel[$batch->expiry_status] }}</span></td>
                    <td class="td text-right">{{ $batch->qty }}</td>
                    <td class="td text-right">₹{{ number_format($batch->mrp, 2) }}</td>
                    <td class="td text-right font-semibold text-slate-900">₹{{ number_format($batch->stock_value) }}</td>
                    <td class="td text-right">
                        @if(auth()->user()->hasPermission('pharmacy.manage'))
                            <form method="POST" action="{{ route('tenant.batches.destroy', [$tenant, $batch]) }}"
                                  data-confirm="Delete batch {{ $batch->batch_no }}?">
                                @csrf @method('DELETE')
                                <button class="inline-flex min-h-[44px] items-center px-2 font-semibold text-rose-600 hover:text-rose-700">Delete</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="td py-10 text-center text-slate-500">No batches match. Add the first batch to start expiry tracking.</td></tr>
            @endforelse
            </tbody></table></div>
        <div class="p-4">{{ $batches->links() }}</div>
    </div>
</div>
@endsection
