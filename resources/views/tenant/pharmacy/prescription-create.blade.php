@extends('layouts.tenant')
@section('title', 'New Prescription')
@section('heading', 'New Prescription')
@section('content')

<div>
    <a href="{{ route('tenant.prescriptions.index', $tenant) }}"
       class="inline-flex min-h-[44px] items-center gap-1 text-[13px] font-medium text-slate-500 transition hover:text-slate-900">
        <span class="rotate-90">@include('partials.icon', ['name' => 'chevron', 'class' => 'h-3.5 w-3.5'])</span>
        Prescriptions
    </a>
    <h2 class="page-title">New prescription</h2>
    <p class="mt-1 text-sm text-slate-500">Patient and doctor details, the prescription scan, and the medicine lines to dispense.</p>
</div>

@if($errors->any())
    <div class="mt-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
        <p class="font-semibold">Please fix the following:</p>
        <ul class="mt-1 list-inside list-disc">
            @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
        </ul>
    </div>
@endif

<form method="POST" action="{{ route('tenant.prescriptions.store', $tenant) }}"
      enctype="multipart/form-data" class="mt-5 space-y-5">
    @csrf

    <div class="card p-5 sm:p-6">
        <h3 class="section-title">Patient &amp; doctor</h3>
        <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            <div><label class="label">Patient name *</label>
                <input name="patient_name" required value="{{ old('patient_name') }}" class="input" placeholder="e.g. Ramesh Patel"></div>
            <div><label class="label">Patient phone</label>
                <input name="patient_phone" value="{{ old('patient_phone') }}" class="input" placeholder="98XXXXXXXX"></div>
            <div><label class="label">Linked customer</label>
                <select name="customer_id" class="input">
                    <option value="">— not linked —</option>
                    @foreach($customers as $customer)
                        <option value="{{ $customer->id }}" @selected(old('customer_id') == $customer->id)>
                            {{ $customer->name }}@if($customer->phone) · {{ $customer->phone }} @endif
                        </option>
                    @endforeach
                </select></div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="label">Age</label>
                    <input name="patient_age" type="number" min="0" max="150" value="{{ old('patient_age') }}" class="input"></div>
                <div><label class="label">Gender</label>
                    <select name="patient_gender" class="input">
                        <option value="">—</option>
                        @foreach(['male' => 'Male', 'female' => 'Female', 'other' => 'Other'] as $value => $label)
                            <option value="{{ $value }}" @selected(old('patient_gender') === $value)>{{ $label }}</option>
                        @endforeach
                    </select></div>
            </div>
            <div><label class="label">Doctor name</label>
                <input name="doctor_name" value="{{ old('doctor_name') }}" class="input" placeholder="e.g. Dr. Meera Shah"></div>
            <div><label class="label">Doctor reg. no</label>
                <input name="doctor_reg_no" value="{{ old('doctor_reg_no') }}" class="input"></div>
            <div><label class="label">Prescribed on</label>
                <input name="prescribed_on" type="date" max="{{ now()->toDateString() }}"
                       value="{{ old('prescribed_on', now()->toDateString()) }}" class="input"></div>
            <div class="sm:col-span-2"><label class="label">Prescription scan (photo or PDF, max 5 MB)</label>
                <input name="prescription_file" type="file" accept="image/jpeg,image/png,image/webp,application/pdf" class="input"></div>
        </div>
        <div class="mt-3"><label class="label">Notes</label>
            <textarea name="notes" rows="2" class="input" placeholder="Allergies, refill note...">{{ old('notes') }}</textarea></div>
    </div>

    <div class="card p-5 sm:p-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h3 class="section-title">Medicines</h3>
            <button type="button" id="add-item" class="btn-secondary min-h-[44px]">
                @include('partials.icon', ['name' => 'plus', 'class' => 'h-4 w-4']) Add medicine
            </button>
        </div>
        <p class="mt-1 text-sm text-slate-500">Pick a product to fill name and price, or type the medicine name. Batches are listed earliest-expiry first; expired batches are not offered.</p>

        <div id="items" class="mt-4 space-y-3">
            @foreach(old('items', [[]]) as $i => $oldItem)
                @include('tenant.pharmacy._item-row', ['i' => $i, 'oldItem' => $oldItem])
            @endforeach
        </div>
    </div>

    <button class="btn-primary min-h-[44px] w-full sm:w-auto">
        @include('partials.icon', ['name' => 'check', 'class' => 'h-4 w-4']) Save Prescription
    </button>
</form>

<template id="item-template">
    @include('tenant.pharmacy._item-row', ['i' => '__INDEX__', 'oldItem' => []])
</template>

<script>
(function () {
    var items = document.getElementById('items');
    var template = document.getElementById('item-template');

    function renumber() {
        items.querySelectorAll('[data-item-row]').forEach(function (row, index) {
            row.querySelectorAll('[name]').forEach(function (field) {
                field.name = field.name.replace(/items\[[^\]]*\]/, 'items[' + index + ']');
            });
        });
    }

    document.getElementById('add-item').addEventListener('click', function () {
        var html = template.innerHTML.replaceAll('__INDEX__', items.children.length);
        var wrapper = document.createElement('div');
        wrapper.innerHTML = html.trim();
        items.appendChild(wrapper.firstElementChild);
        renumber();
    });

    items.addEventListener('click', function (event) {
        var button = event.target.closest('[data-remove-item]');
        if (!button || items.children.length <= 1) return;
        button.closest('[data-item-row]').remove();
        renumber();
    });

    // picking a product fills the medicine name + price snapshot
    items.addEventListener('change', function (event) {
        if (!event.target.matches('[data-product-select]')) return;
        var row = event.target.closest('[data-item-row]');
        var option = event.target.selectedOptions[0];
        if (!option || !option.value) return;
        var name = row.querySelector('[data-item-name]');
        var price = row.querySelector('[data-item-price]');
        var unit = row.querySelector('[data-item-unit]');
        if (name && !name.value) name.value = option.dataset.name || '';
        if (price && !price.value) price.value = option.dataset.price || '';
        if (unit && !unit.value) unit.value = option.dataset.unit || '';
    });
})();
</script>
@endsection
