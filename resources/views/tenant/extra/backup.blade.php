@extends('layouts.tenant')
@section('title', 'Backup / Export')
@section('heading', '💾 Backup / Export Data (64)')
@section('content')

<div class="rounded-3xl text-white p-6 sm:p-8 shadow-xl shadow-indigo-200"
     style="background: linear-gradient(120deg,#312e81,#1d4ed8 60%,#0e7490)">
    <h2 class="text-2xl font-extrabold">Your data, always yours</h2>
    <p class="text-slate-200 mt-2 text-sm max-w-xl">
        Download a full backup of {{ $tenant->name }} anytime — products, customers,
        orders, invoices, suppliers and staff in one JSON file.
    </p>
    <a href="{{ route('tenant.backup.json', $tenant) }}"
       class="inline-block mt-5 bg-white text-indigo-700 font-bold rounded-xl px-5 py-2.5 hover:bg-indigo-50">
        ⬇️ Download full backup (JSON)</a>
</div>

<div class="grid grid-cols-2 xl:grid-cols-3 gap-4 mt-5">
    @foreach($counts as $label => $count)
        <div class="card p-5">
            <p class="text-xs font-bold uppercase tracking-wide text-slate-400">{{ $label }}</p>
            <p class="text-2xl sm:text-3xl font-extrabold mt-1.5">{{ number_format($count) }}</p>
            <p class="text-xs text-slate-500 mt-1">records in backup</p>
        </div>
    @endforeach
</div>

<div class="card p-5 sm:p-6 mt-5">
    <h3 class="font-extrabold text-lg">CSV exports</h3>
    <p class="text-sm text-slate-500 mt-1">Need Excel instead? Export individual lists as CSV.</p>
    <div class="flex flex-wrap gap-3 mt-4">
        @foreach(['sales', 'invoices', 'products', 'customers'] as $type)
            <a href="{{ route('tenant.reports.export.csv', [$tenant, $type]) }}" class="btn-ghost capitalize">
                {{ $type }}.csv</a>
        @endforeach
    </div>
</div>
@endsection
