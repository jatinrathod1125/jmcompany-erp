@extends('layouts.tenant')
@section('title', 'Export')
@section('heading', 'Export Excel / PDF')
@section('content')
@include('tenant.reports._filter')

<div class="grid sm:grid-cols-2 xl:grid-cols-4 gap-4 mt-5">
    @foreach([
        ['sales', 'chart', 'Sales', $counts['sales'] . ' orders in range'],
        ['invoices', 'receipt', 'Invoices', $counts['invoices'] . ' invoices in range'],
        ['products', 'cube', 'Products', $counts['products'] . ' products'],
        ['customers', 'users', 'Customers', $counts['customers'] . ' customers'],
    ] as [$type, $icon, $label, $hint])
        <div class="card p-5">
            <h3 class="section-title flex items-center gap-2"><span class="text-indigo-600">@include('partials.icon', ['name' => $icon, 'class' => 'h-5 w-5'])</span>{{ $label }}</h3>
            <p class="text-sm text-slate-500 mt-1">{{ $hint }}</p>
            <a href="{{ route('tenant.reports.export.csv', [$tenant, $type]) }}?from={{ $from->toDateString() }}&to={{ $to->toDateString() }}"
               class="btn-primary mt-4 min-h-[44px]">@include('partials.icon', ['name' => 'document', 'class' => 'h-4 w-4']) Download CSV</a>
            <p class="text-xs text-slate-500 mt-2">Opens directly in Excel / Google Sheets</p>
        </div>
    @endforeach
</div>

<div class="card p-5 sm:p-6 mt-5 flex flex-wrap items-center gap-4">
    <div class="flex-1 min-w-[220px]">
        <h3 class="section-title flex items-center gap-2"><span class="text-indigo-600">@include('partials.icon', ['name' => 'document', 'class' => 'h-5 w-5'])</span>Sales summary PDF</h3>
        <p class="text-sm text-slate-500 mt-1">Print-ready summary for the selected range — use “Save as PDF” in the print dialog.</p>
    </div>
    <a href="{{ route('tenant.reports.export.print', $tenant) }}?from={{ $from->toDateString() }}&to={{ $to->toDateString() }}"
       target="_blank" class="btn-primary min-h-[44px]">Open print view</a>
</div>
@endsection
