@extends('layouts.tenant')
@section('title', 'Backup / Export')
@section('heading', 'Backup / Export Data')
@section('content')

<div class="card p-5 sm:p-6">
    <h2 class="section-title !text-lg">Your data, always yours</h2>
    <p class="text-slate-500 mt-2 text-sm max-w-xl">
        Download a full backup of {{ $tenant->name }} anytime — products, customers,
        orders, invoices, suppliers and staff in one JSON file.
    </p>
    <a href="{{ route('tenant.backup.json', $tenant) }}"
       class="btn-primary mt-5 min-h-[44px]">@include('partials.icon', ['name' => 'document', 'class' => 'h-4 w-4']) Download full backup (JSON)</a>
</div>

<div class="grid grid-cols-2 xl:grid-cols-3 gap-4 mt-5">
    @foreach($counts as $label => $count)
        <div class="card p-5">
            <p class="kpi-label">{{ $label }}</p>
            <p class="kpi-value tabular-nums">{{ number_format($count) }}</p>
            <p class="text-xs text-slate-500 mt-1">records in backup</p>
        </div>
    @endforeach
</div>

<div class="card p-5 sm:p-6 mt-5">
    <h3 class="section-title">CSV exports</h3>
    <p class="text-sm text-slate-500 mt-1">Need Excel instead? Export individual lists as CSV.</p>
    <div class="flex flex-wrap gap-3 mt-4">
        @foreach(['sales', 'invoices', 'products', 'customers'] as $type)
            <a href="{{ route('tenant.reports.export.csv', [$tenant, $type]) }}" class="btn-secondary capitalize min-h-[44px]">
                {{ $type }}.csv</a>
        @endforeach
    </div>
</div>
@endsection
