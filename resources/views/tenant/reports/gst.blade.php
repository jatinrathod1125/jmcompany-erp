@extends('layouts.tenant')
@section('title', 'GST Report')
@section('heading', 'GST Report')
@section('content')
@include('tenant.reports._filter')

<div class="grid grid-cols-2 xl:grid-cols-4 gap-4 mt-5">
    @foreach([
        ['Taxable Value', '₹' . number_format($taxable), 'invoices in range'],
        ['Total GST', '₹' . number_format($gst), 'to be paid'],
        ['CGST (50%)', '₹' . number_format($cgst), 'central share'],
        ['SGST (50%)', '₹' . number_format($sgst), 'state share'],
    ] as [$label, $value, $hint])
        <div class="card p-5">
            <p class="kpi-label">{{ $label }}</p>
            <p class="kpi-value tabular-nums">{{ $value }}</p>
            <p class="text-xs text-slate-500 mt-1">{{ $hint }}</p>
        </div>
    @endforeach
</div>

<div class="grid lg:grid-cols-2 gap-5 mt-5">
    <div class="card p-5 sm:p-6">
        <h3 class="section-title">Rate-wise breakup</h3>
        <div class="mt-4 overflow-x-auto"><table class="w-full text-sm min-w-[420px]">
            <thead><tr>
                <th class="th">GST rate</th><th class="th !text-right">Taxable</th>
                <th class="th !text-right">CGST</th><th class="th !text-right">SGST</th>
            </tr></thead>
            <tbody>
            @forelse($rates as $rate => $row)
                <tr class="transition hover:bg-slate-50">
                    <td class="td font-semibold text-slate-900 tabular-nums">{{ $rate }}%</td>
                    <td class="td text-right tabular-nums">₹{{ number_format($row['taxable']) }}</td>
                    <td class="td text-right tabular-nums">₹{{ number_format($row['tax'] / 2) }}</td>
                    <td class="td text-right tabular-nums">₹{{ number_format($row['tax'] / 2) }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="td !py-6 text-center text-slate-500">No invoices in this range.</td></tr>
            @endforelse
            </tbody>
        </table></div>
        <p class="text-sm text-slate-500 mt-4">
            POS sales in range: <span class="font-semibold text-slate-900 tabular-nums">₹{{ number_format($posSales) }}</span>
            (tax collected ₹{{ number_format($posTax) }}) · GSTIN: <span class="font-semibold text-slate-900">{{ $tenant->gst_number ?? '—' }}</span>
        </p>
    </div>

    <div class="card p-5 sm:p-6">
        <h3 class="section-title">Invoices</h3>
        <div class="mt-4 overflow-x-auto"><table class="w-full text-sm min-w-[420px]">
            <thead><tr>
                <th class="th">Invoice</th><th class="th">Customer</th>
                <th class="th !text-right">Tax</th><th class="th !text-right">Total</th>
            </tr></thead>
            <tbody>
            @forelse($invoices as $invoice)
                <tr class="transition hover:bg-slate-50">
                    <td class="td font-semibold text-slate-900">{{ $invoice->invoice_no }}</td>
                    <td class="td">{{ $invoice->customer_name }}</td>
                    <td class="td text-right tabular-nums">₹{{ number_format($invoice->tax) }}</td>
                    <td class="td text-right font-semibold text-slate-900 tabular-nums">₹{{ number_format($invoice->total) }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="td !py-6 text-center text-slate-500">No invoices.</td></tr>
            @endforelse
            </tbody>
        </table></div>
    </div>
</div>
@endsection
