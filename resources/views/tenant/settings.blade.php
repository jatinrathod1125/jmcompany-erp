@extends('layouts.tenant')
@section('title', 'Settings')
@section('heading', 'Business Settings')
@section('content')
<form method="POST" action="{{ route('tenant.settings.update', $tenant) }}" enctype="multipart/form-data"
      class="space-y-5 max-w-3xl" x-data="{ color: '{{ old('theme_color', $tenant->theme_color) }}' }">
    @csrf @method('PUT')

    <div class="card p-6 sm:p-8">
        <h2 class="section-title">Business profile</h2>
        <div class="grid sm:grid-cols-2 gap-4 mt-5">
            <div>
                <label class="label">Business type</label>
                <select name="business_type" class="input">
                    @foreach(['bakery', 'cafe', 'restaurant', 'salon', 'kirana', 'pharmacy'] as $type)
                        <option value="{{ $type }}" @selected(old('business_type', $tenant->business_type) === $type)>{{ ucfirst($type) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="label">Phone</label>
                <input name="phone" value="{{ old('phone', $tenant->phone) }}" class="input">
            </div>
            <div class="sm:col-span-2">
                <label class="label">Address</label>
                <input name="address" value="{{ old('address', $tenant->address) }}" class="input">
            </div>
            <div>
                <label class="label">City</label>
                <input name="city" value="{{ old('city', $tenant->city) }}" class="input">
            </div>
            <div>
                <label class="label">GST number</label>
                <input name="gst_number" value="{{ old('gst_number', $tenant->gst_number) }}" class="input">
            </div>
            <div>
                <label class="label">Default tax %</label>
                <input name="tax_percent" type="number" step="0.01" min="0" max="50"
                       value="{{ old('tax_percent', $tenant->tax_percent) }}" class="input">
            </div>
            <div>
                <label class="label">Logo</label>
                <input name="logo" type="file" accept="image/*" class="input">
                @if($tenant->logo)
                    <img src="{{ asset($tenant->logo) }}" class="h-12 mt-2 rounded-lg" alt="Current logo">
                @endif
            </div>
        </div>

        <div class="mt-5">
            <label class="label">Theme color</label>
            <input type="hidden" name="theme_color" x-model="color">
            <div class="flex flex-wrap gap-3">
                @foreach(['#4f46e5', '#0891b2', '#059669', '#d97706', '#dc2626', '#7c3aed'] as $color)
                    <button type="button" @click="color = '{{ $color }}'"
                            class="h-11 w-11 rounded-full ring-offset-2 transition"
                            :class="color === '{{ $color }}' && 'ring-4 ring-slate-300'"
                            style="background: {{ $color }}"></button>
                @endforeach
            </div>
        </div>
    </div>

    <div class="card p-6 sm:p-8">
        <h2 class="section-title">Invoice settings
            <span class="badge-indigo ml-2 align-middle">DESIGNER IN PHASE 3</span>
        </h2>
        @php $invoice = $tenant->settings['invoice'] ?? []; @endphp
        <div class="grid sm:grid-cols-2 gap-4 mt-5">
            <div>
                <label class="label">Invoice template</label>
                <select name="invoice_template" class="input">
                    @foreach(['classic' => 'Classic', 'modern' => 'Modern', 'thermal' => 'Thermal Receipt'] as $value => $label)
                        <option value="{{ $value }}" @selected(($invoice['invoice_template'] ?? '') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="label">Footer note</label>
                <input name="invoice_footer" value="{{ $invoice['invoice_footer'] ?? 'Thank you, visit again!' }}" class="input">
            </div>
            <label class="flex min-h-[44px] items-center gap-2 text-sm font-medium text-slate-700">
                <input type="checkbox" name="show_gst" value="1" class="rounded border-slate-300 text-indigo-600"
                       @checked($invoice['show_gst'] ?? true)> Show GST breakup on invoice
            </label>
        </div>
    </div>

    @if(auth()->user()->hasPermission('settings.manage'))
        <button class="btn-primary min-h-[44px] !px-8 !py-3">Save Settings</button>
    @else
        <p class="text-sm text-slate-500">Only the owner can change business settings.</p>
    @endif
</form>
@endsection
