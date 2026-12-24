@extends('layouts.tenant')
@section('title', 'GST Report')
@section('heading', '🧾 GST Report (57)')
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
            <p class="text-xs font-bold uppercase tracking-wide text-slate-400">{{ $label }}</p>
            <p class="text-2xl sm:text-3xl font-extrabold mt-1.5">{{ $value }}</p>
            <p class="text-xs text-slate-500 mt-1">{{ $hint }}</p>
        </div>
    @endforeach
</div>

<div class="grid lg:grid-cols-2 gap-5 mt-5">
    <div class="card p-5 sm:p-6">
        <h3 class="font-extrabold text-lg">Rate-wise breakup</h3>
        <table class="w-full text-sm mt-4">
            <thead><tr class="text-left text-slate-400 border-b">
                <th class="py-2">GST rate</th><th class="text-right">Taxable</th>
                <th class="text-right">CGST</th><th class="text-right">SGST</th>
            </tr></thead>
            <tbody>
            @forelse($rates as $rate => $row)
                <tr class="border-b border-slate-50">
                    <td class="py-2.5 font-bold">{{ $rate }}%</td>
                    <td class="text-right">₹{{ number_format($row['taxable']) }}</td>
                    <td class="text-right">₹{{ number_format($row['tax'] / 2) }}</td>
                    <td class="text-right">₹{{ number_format($row['tax'] / 2) }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="py-6 text-center text-slate-500">No invoices in this range.</td></tr>
            @endforelse
            </tbody>
        </table>
        <p class="text-sm text-slate-500 mt-4">
            POS sales in range: <b>₹{{ number_format($posSales) }}</b>
            (tax collected ₹{{ number_format($posTax) }}) · GSTIN: <b>{{ $tenant->gst_number ?? '—' }}</b>
        </p>
    </div>

    <div class="card p-5 sm:p-6 overflow-x-auto">
        <h3 class="font-extrabold text-lg">Invoices</h3>
        <table class="w-full text-sm mt-4 min-w-[420px]">
            <thead><tr class="text-left text-slate-400 border-b">
                <th class="py-2">Invoice</th><th>Customer</th>
                <th class="text-right">Tax</th><th class="text-right">Total</th>
            </tr></thead>
            <tbody>
            @forelse($invoices as $invoice)
                <tr class="border-b border-slate-50">
                    <td class="py-2.5 font-bold">{{ $invoice->invoice_no }}</td>
                    <td>{{ $invoice->customer_name }}</td>
                    <td class="text-right">₹{{ number_format($invoice->tax) }}</td>
                    <td class="text-right font-bold">₹{{ number_format($invoice->total) }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="py-6 text-center text-slate-500">No invoices.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
