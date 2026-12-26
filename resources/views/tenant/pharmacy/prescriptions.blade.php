@extends('layouts.tenant')
@section('title', 'Prescriptions')
@section('heading', 'Prescriptions')
@section('content')
@php
    $statusBadge = ['pending' => 'badge-amber', 'ready' => 'badge-indigo',
        'dispensed' => 'badge-green', 'cancelled' => 'badge-red'];
@endphp

<div class="flex flex-wrap items-end justify-between gap-3">
    <div>
        <h2 class="page-title">Prescriptions</h2>
        <p class="mt-1 text-sm text-slate-500">Patient prescriptions, medicine lines and dispensing status.</p>
    </div>
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('tenant.batches.index', $tenant) }}" class="btn-secondary min-h-[44px]">
            @include('partials.icon', ['name' => 'cube', 'class' => 'h-4 w-4']) Batches &amp; Expiry
        </a>
        @if(auth()->user()->hasPermission('pharmacy.manage'))
            <a href="{{ route('tenant.prescriptions.create', $tenant) }}" class="btn-primary min-h-[44px]">
                @include('partials.icon', ['name' => 'plus', 'class' => 'h-4 w-4']) New Prescription
            </a>
        @endif
    </div>
</div>

@if($expiryAlerts['expired_count'] || $expiryAlerts['expiring_soon_count'])
    <div class="mt-4 flex flex-wrap items-center gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
        @include('partials.icon', ['name' => 'warn', 'class' => 'h-5 w-5 shrink-0'])
        <span>
            <strong>Expiry alert:</strong>
            {{ $expiryAlerts['expired_count'] }} batch(es) expired
            (₹{{ number_format($expiryAlerts['expired_value']) }} at cost),
            {{ $expiryAlerts['expiring_soon_count'] }} expiring within 90 days.
        </span>
        <a href="{{ route('tenant.batches.index', [$tenant, 'expiry' => 'expired']) }}"
           class="ml-auto inline-flex min-h-[44px] items-center font-semibold underline">Review batches</a>
    </div>
@endif

<div class="grid grid-cols-2 gap-4 mt-5 lg:grid-cols-4">
    @foreach([['Pending', $stats['pending']], ['Ready to dispense', $stats['ready']],
              ['Dispensed today', $stats['dispensed_today']], ['Total prescriptions', $stats['total']]] as [$label, $value])
        <div class="card p-5"><p class="kpi-label">{{ $label }}</p><p class="kpi-value">{{ $value }}</p></div>
    @endforeach
</div>

<div class="card mt-5 overflow-hidden">
    <form method="GET" class="flex flex-wrap gap-2 p-4 border-b border-slate-100">
        <input name="search" value="{{ request('search') }}" class="input flex-1 min-w-[160px]"
               placeholder="Prescription no / patient / phone / doctor">
        <select name="status" class="input !w-full sm:!w-44" onchange="this.form.submit()">
            <option value="">All statuses</option>
            @foreach($statuses as $status)
                <option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst($status) }}</option>
            @endforeach
        </select>
        <button class="btn-secondary min-h-[44px]">@include('partials.icon', ['name' => 'search', 'class' => 'h-4 w-4']) Search</button>
    </form>
    <div class="overflow-x-auto"><table class="w-full text-sm min-w-[720px]">
        <thead><tr>
            <th class="th">Prescription</th><th class="th">Patient</th><th class="th">Doctor</th>
            <th class="th text-right">Medicines</th><th class="th text-right">Value</th>
            <th class="th">Status</th><th class="th text-right">Open</th></tr></thead>
        <tbody>
        @forelse($prescriptions as $rx)
            <tr class="hover:bg-slate-50">
                <td class="td"><span class="font-semibold text-slate-900">{{ $rx->prescription_no }}</span>
                    <span class="block text-xs text-slate-400">{{ $rx->prescribed_on?->format('d M Y') }}</span></td>
                <td class="td"><span class="font-semibold text-slate-900">{{ $rx->patient_name }}</span>
                    <span class="block text-xs text-slate-400">{{ $rx->patient_phone ?? '—' }}@if($rx->patient_age) · {{ $rx->patient_age }} yrs @endif</span></td>
                <td class="td">{{ $rx->doctor_name ?? '—' }}</td>
                <td class="td text-right">{{ $rx->items->count() }}</td>
                <td class="td text-right font-semibold text-slate-900">₹{{ number_format($rx->total) }}</td>
                <td class="td"><span class="{{ $statusBadge[$rx->status] ?? 'badge-slate' }}">{{ ucfirst($rx->status) }}</span></td>
                <td class="td text-right"><a class="inline-flex min-h-[44px] items-center gap-1 font-semibold text-indigo-600 hover:underline"
                    href="{{ route('tenant.prescriptions.show', [$tenant, $rx]) }}">View @include('partials.icon', ['name' => 'arrow', 'class' => 'h-4 w-4'])</a></td>
            </tr>
        @empty
            <tr><td colspan="7" class="td py-10 text-center text-slate-500">
                No prescriptions yet.
                @if(auth()->user()->hasPermission('pharmacy.manage'))
                    <a class="font-semibold text-indigo-600 hover:underline" href="{{ route('tenant.prescriptions.create', $tenant) }}">Add the first one</a>.
                @endif
            </td></tr>
        @endforelse
        </tbody></table></div>
    <div class="p-4">{{ $prescriptions->links() }}</div>
</div>
@endsection
