@extends('layouts.tenant')
@section('title', 'Prescription ' . $prescription->prescription_no)
@section('heading', 'Prescription ' . $prescription->prescription_no)
@section('content')
@php
    $statusBadge = ['pending' => 'badge-amber', 'ready' => 'badge-indigo',
        'dispensed' => 'badge-green', 'cancelled' => 'badge-red'];
    $statusLabel = ['pending' => 'Mark pending', 'ready' => 'Mark ready',
        'dispensed' => 'Dispense', 'cancelled' => 'Cancel prescription'];
@endphp

<div class="flex flex-wrap items-end justify-between gap-3">
    <div>
        <a href="{{ route('tenant.prescriptions.index', $tenant) }}"
           class="inline-flex min-h-[44px] items-center gap-1 text-[13px] font-medium text-slate-500 transition hover:text-slate-900">
            <span class="rotate-90">@include('partials.icon', ['name' => 'chevron', 'class' => 'h-3.5 w-3.5'])</span>
            Prescriptions
        </a>
        <h2 class="page-title">{{ $prescription->prescription_no }} · {{ $prescription->patient_name }}</h2>
        <p class="mt-1 text-sm text-slate-500">
            Prescribed {{ $prescription->prescribed_on?->format('d M Y') ?? '—' }}
            @if($prescription->doctor_name) by {{ $prescription->doctor_name }} @endif
            @if($prescription->dispensed_at) · dispensed {{ $prescription->dispensed_at->format('d M Y, h:i A') }} @endif
        </p>
    </div>
    <span class="{{ $statusBadge[$prescription->status] ?? 'badge-slate' }}">{{ ucfirst($prescription->status) }}</span>
</div>

<div class="grid gap-5 mt-5 lg:grid-cols-3 items-start">
    <div class="card overflow-hidden lg:col-span-2">
        <div class="overflow-x-auto"><table class="w-full text-sm min-w-[640px]">
            <thead><tr>
                <th class="th">Medicine</th><th class="th">Dosage</th><th class="th">Batch</th>
                <th class="th text-right">Qty</th><th class="th text-right">Price</th><th class="th text-right">Total</th></tr></thead>
            <tbody>
            @foreach($prescription->items as $item)
                <tr>
                    <td class="td"><span class="font-semibold text-slate-900">{{ $item->name }}</span>
                        @if($item->instructions)<span class="block text-xs text-slate-400">{{ $item->instructions }}</span>@endif</td>
                    <td class="td">{{ $item->dosage ?? '—' }}@if($item->duration_days)<span class="block text-xs text-slate-400">{{ $item->duration_days }} days</span>@endif</td>
                    <td class="td">
                        @if($item->batch)
                            {{ $item->batch->batch_no }}
                            <span class="block text-xs {{ $item->batch->is_expired ? 'font-semibold text-rose-600' : 'text-slate-400' }}">
                                exp {{ $item->batch->expiry_date->format('d M Y') }} · {{ $item->batch->qty }} left
                            </span>
                        @else — @endif
                    </td>
                    <td class="td text-right">{{ $item->qty }} {{ $item->unit }}</td>
                    <td class="td text-right">₹{{ number_format($item->price, 2) }}</td>
                    <td class="td text-right font-semibold text-slate-900">₹{{ number_format($item->total, 2) }}</td>
                </tr>
            @endforeach
            </tbody>
            <tfoot><tr>
                <td colspan="5" class="td text-right font-semibold text-slate-900">Total value</td>
                <td class="td text-right font-bold text-slate-900">₹{{ number_format($prescription->total, 2) }}</td>
            </tr></tfoot>
        </table></div>
        @if($prescription->notes)
            <p class="border-t border-slate-100 px-4 py-3 text-sm text-slate-600"><strong>Notes:</strong> {{ $prescription->notes }}</p>
        @endif
    </div>

    <div class="space-y-5">
        <div class="card p-5">
            <h3 class="section-title">Patient</h3>
            <dl class="mt-3 space-y-2 text-sm">
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Name</dt><dd class="font-semibold text-slate-900">{{ $prescription->patient_name }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Phone</dt><dd>{{ $prescription->patient_phone ?? '—' }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Age / gender</dt>
                    <dd>{{ $prescription->patient_age ?? '—' }}@if($prescription->patient_gender) · {{ ucfirst($prescription->patient_gender) }} @endif</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Doctor</dt><dd>{{ $prescription->doctor_name ?? '—' }}</dd></div>
                @if($prescription->doctor_reg_no)
                    <div class="flex justify-between gap-3"><dt class="text-slate-500">Doctor reg. no</dt><dd>{{ $prescription->doctor_reg_no }}</dd></div>
                @endif
                @if($prescription->customer)
                    <div class="flex justify-between gap-3"><dt class="text-slate-500">Customer</dt>
                        <dd><a class="font-semibold text-indigo-600 hover:underline"
                               href="{{ route('tenant.customers.show', [$tenant, $prescription->customer]) }}">{{ $prescription->customer->name }}</a></dd></div>
                @endif
                @if($prescription->user)
                    <div class="flex justify-between gap-3"><dt class="text-slate-500">Added by</dt><dd>{{ $prescription->user->name }}</dd></div>
                @endif
            </dl>

            @if($prescription->file_url)
                <div class="mt-4 border-t border-slate-100 pt-4">
                    <p class="label">Prescription scan</p>
                    @if($prescription->file_is_pdf)
                        <a href="{{ $prescription->file_url }}" target="_blank" rel="noopener"
                           class="btn-secondary min-h-[44px] w-full">
                            @include('partials.icon', ['name' => 'document', 'class' => 'h-4 w-4']) Open PDF scan
                        </a>
                    @else
                        <a href="{{ $prescription->file_url }}" target="_blank" rel="noopener" class="block">
                            <img src="{{ $prescription->file_url }}" alt="Prescription scan for {{ $prescription->patient_name }}"
                                 class="max-h-80 w-full rounded-lg border border-slate-200 object-contain">
                        </a>
                    @endif
                </div>
            @endif
        </div>

        @if($nextStatuses && auth()->user()->hasPermission('pharmacy.manage'))
            <div class="card p-5">
                <h3 class="section-title">Update status</h3>
                <p class="mt-1 text-sm text-slate-500">Dispensing deducts the medicine qty from the selected batches and product stock.</p>
                <div class="mt-3 space-y-2">
                    @foreach($nextStatuses as $status)
                        <form method="POST" action="{{ route('tenant.prescriptions.status', [$tenant, $prescription]) }}"
                              @if($status === 'cancelled') data-confirm="Cancel prescription {{ $prescription->prescription_no }}?" @endif>
                            @csrf @method('PATCH')
                            <input type="hidden" name="status" value="{{ $status }}">
                            <button class="{{ $status === 'dispensed' ? 'btn-primary' : 'btn-secondary' }} min-h-[44px] w-full">
                                {{ $statusLabel[$status] ?? ucfirst($status) }}
                            </button>
                        </form>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</div>
@endsection
