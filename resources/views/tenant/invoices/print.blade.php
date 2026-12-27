<!DOCTYPE html>
<html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $invoice->invoice_no }} — {{ $tenant->name }}</title>
@vite(['resources/css/app.css'])
<style>@media print { .no-print { display: none !important; } body { background: #fff; } }
@page { size: A4; margin: 12mm; }</style>
</head>
<body class="bg-slate-50 p-4 font-sans text-slate-800 sm:p-8">
<div class="no-print max-w-3xl mx-auto flex flex-wrap gap-3 mb-4">
    <button onclick="window.print()" class="btn-primary min-h-[44px]">@include('partials.icon', ['name' => 'document', 'class' => 'h-4 w-4']) Print / Save PDF</button>
    <a href="{{ route('tenant.invoices.thermal', [$tenant, $invoice]) }}" class="btn-secondary min-h-[44px]">@include('partials.icon', ['name' => 'receipt', 'class' => 'h-4 w-4']) Thermal 80mm</a>
    <a href="{{ route('tenant.invoices.index', $tenant) }}" class="btn-secondary min-h-[44px]">Invoices</a>
    <a href="{{ route('tenant.invoice-designer', $tenant) }}" class="btn-secondary min-h-[44px]">Change design</a>
</div>

@php $classic = $design['template'] === 'classic'; @endphp
<div class="card mx-auto max-w-3xl overflow-hidden {{ $classic ? 'border-t-4' : '' }}"
     @if($classic) style="border-top-color:{{ $design['color'] }}" @endif>
    @if(!$classic)<div class="h-1.5" style="background:{{ $design['color'] }}"></div>@endif

    @if($classic)
        <div class="p-6 sm:p-10 pb-0 flex items-start justify-between gap-4">
            <div>
                @if($design['show_logo'])<img src="{{ asset('images/logo-mark.png') }}" class="h-14 w-14 rounded object-contain bg-white p-0.5 mb-2">@endif
                <p class="text-2xl font-bold" style="color:{{ $design['color'] }}">{{ $tenant->name }}</p>
                @if($design['show_phone'])<p class="text-sm text-slate-500">{{ $tenant->address }}<br>{{ $tenant->city }} · {{ $tenant->phone }}</p>@endif
                @if($design['show_gst'] && $tenant->gst_number)<p class="text-sm text-slate-500">GSTIN: {{ $tenant->gst_number }}</p>@endif
            </div>
            <div class="text-right shrink-0"><p class="font-bold text-xl">TAX INVOICE</p>
                <p class="text-sm text-slate-500">{{ $invoice->invoice_no }}<br>{{ $invoice->created_at->format('d M Y') }}</p></div>
        </div>
    @else
        <div class="p-6 pb-0 sm:p-10 sm:pb-0">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div class="flex items-center gap-3">
                    @if($design['show_logo'])<img src="{{ asset('images/logo-mark.png') }}" class="h-14 w-14 rounded-lg border border-slate-200 object-contain bg-white p-0.5">@endif
                    <div><p class="text-2xl font-bold text-slate-900">{{ $tenant->name }}</p>
                    @if($design['show_phone'])<p class="text-sm text-slate-500">{{ $tenant->city }} · {{ $tenant->phone }}</p>@endif
                    @if($design['show_gst'] && $tenant->gst_number)<p class="text-sm text-slate-500">GSTIN: {{ $tenant->gst_number }}</p>@endif</div>
                </div>
                <div class="shrink-0 text-right"><p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Tax Invoice</p>
                <p class="text-xl font-bold text-slate-900">{{ $invoice->invoice_no }}</p>
                <p class="text-sm text-slate-500">{{ $invoice->created_at->format('d M Y') }}</p></div>
            </div>
        </div>
    @endif

    <div class="p-6 sm:p-10">
        <div class="flex flex-wrap justify-between gap-4">
            <div><p class="kpi-label uppercase tracking-wider">Billed to</p>
                <p class="font-bold mt-1">{{ $invoice->customer_name ?? $invoice->customer?->name ?? 'Walk-in Customer' }}</p>
                <p class="text-sm text-slate-500">{{ $invoice->customer_phone }}
                @if($invoice->customer_gst)<br>GSTIN: {{ $invoice->customer_gst }}@endif</p></div>
            <div class="text-right">@include('tenant.invoices._status', ['status' => $invoice->status])
                @if($invoice->due_date)<p class="text-sm text-slate-500 mt-2">Due: {{ $invoice->due_date->format('d M Y') }}</p>@endif</div>
        </div>

        <div class="overflow-x-auto mt-6"><table class="w-full text-sm min-w-[520px]">
            <thead><tr>
                <th class="th">#</th><th class="th">Item</th><th class="th text-center">Qty</th>
                <th class="th text-right">Rate</th>@if($design['show_gst'])<th class="th text-right">GST %</th>@endif
                <th class="th text-right">Amount</th></tr></thead>
            <tbody>
            @foreach($invoice->items as $i => $item)
                <tr>
                    <td class="td text-slate-400">{{ $i + 1 }}</td>
                    <td class="td font-semibold text-slate-900">{{ $item['name'] }}</td>
                    <td class="td text-center">{{ $item['qty'] }}</td>
                    <td class="td text-right">₹{{ number_format($item['price'], 2) }}</td>
                    @if($design['show_gst'])<td class="td text-right">{{ $item['tax_percent'] ?? 0 }}%</td>@endif
                    <td class="td text-right font-semibold text-slate-900">₹{{ number_format($item['total'], 2) }}</td>
                </tr>
            @endforeach
            </tbody></table></div>

        <div class="mt-5 ml-auto w-full max-w-64 space-y-1.5 text-sm">
            <p class="flex justify-between"><span class="text-slate-500">Subtotal</span><span class="font-bold">₹{{ number_format($invoice->subtotal, 2) }}</span></p>
            @if($invoice->discount > 0)<p class="flex justify-between"><span class="text-slate-500">Discount</span><span class="font-bold text-emerald-600">− ₹{{ number_format($invoice->discount, 2) }}</span></p>@endif
            @if($design['show_gst'])
                <p class="flex justify-between"><span class="text-slate-500">CGST</span><span class="font-bold">₹{{ number_format($invoice->tax / 2, 2) }}</span></p>
                <p class="flex justify-between"><span class="text-slate-500">SGST</span><span class="font-bold">₹{{ number_format($invoice->tax / 2, 2) }}</span></p>
            @endif
            <p class="flex justify-between border-t pt-2.5 text-lg"><span class="font-bold">Grand Total</span>
               <span class="font-bold" style="color:{{ $design['color'] }}">₹{{ number_format($invoice->total, 2) }}</span></p>
            <p class="flex justify-between"><span class="text-slate-500">Paid</span><span class="font-bold text-emerald-600">₹{{ number_format($invoice->paid_amount, 2) }}</span></p>
            @if($invoice->dueAmount() > 0)<p class="flex justify-between"><span class="text-slate-500">Balance Due</span><span class="font-bold text-rose-600">₹{{ number_format($invoice->dueAmount(), 2) }}</span></p>@endif
        </div>

        @if($invoice->notes)<p class="mt-6 text-sm text-slate-500">Note: {{ $invoice->notes }}</p>@endif
        <p class="mt-8 text-center text-sm text-slate-500">{{ $design['footer'] }}</p>
        <p class="mt-1 text-center text-xs text-slate-400">Powered by JM Company ERP</p>
    </div>
</div>
</body></html>
