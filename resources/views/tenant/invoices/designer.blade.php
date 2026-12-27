@extends('layouts.tenant')
@section('title', 'Invoice Designer')
@section('heading', 'Invoice Designer')
@section('content')

@php $designJson = $design; @endphp

<div class="grid lg:grid-cols-5 gap-5 items-start" x-data="designer()">
    {{-- controls --}}
    <form method="POST" action="{{ route('tenant.invoice-designer.update', $tenant) }}" class="card p-5 lg:col-span-2">
        @csrf @method('PUT')
        <h3 class="section-title">Design your invoice</h3>
        <p class="text-sm text-slate-500 mt-1">Change karo, preview tarat dekhase.</p>

        <label class="label mt-5">Template</label>
        <div class="grid grid-cols-3 gap-2">
            @foreach(['modern' => 'Modern', 'classic' => 'Classic', 'thermal' => 'Thermal'] as $value => $label)
                <label class="cursor-pointer">
                    <input type="radio" name="template" value="{{ $value }}" x-model="template" class="peer sr-only">
                    <span class="flex min-h-[44px] items-center justify-center rounded-lg border border-slate-200 px-2 py-2.5 text-center text-sm font-semibold text-slate-700 peer-checked:border-indigo-600 peer-checked:bg-indigo-50 peer-checked:text-indigo-700">{{ $label }}</span>
                </label>
            @endforeach
        </div>

        <label class="label mt-5">Brand color</label>
        <div class="flex flex-wrap items-center gap-2">
            @foreach(['#4f46e5', '#0891b2', '#059669', '#dc2626', '#d97706', '#db2777', '#0f172a'] as $color)
                <button type="button" @click="color = '{{ $color }}'"
                        class="h-11 w-11 rounded-full ring-offset-2 transition" style="background:{{ $color }}"
                        :class="color === '{{ $color }}' && 'ring-2 ring-slate-400 scale-110'"></button>
            @endforeach
            <input type="color" name="color" x-model="color" class="h-11 w-12 cursor-pointer rounded-lg border border-slate-200">
        </div>

        <div class="mt-5 space-y-3">
            @foreach(['show_logo' => 'Show logo', 'show_gst' => 'Show GSTIN + GST breakup', 'show_phone' => 'Show phone / address'] as $key => $label)
                <label class="flex min-h-[44px] cursor-pointer items-center justify-between gap-3">
                    <span class="text-sm font-semibold">{{ $label }}</span>
                    <input type="checkbox" name="{{ $key }}" value="1" x-model="{{ $key }}" class="h-5 w-5 accent-indigo-600">
                </label>
            @endforeach
        </div>

        <label class="label mt-5">Footer note</label>
        <input name="footer" x-model="footer" maxlength="150" class="input" placeholder="Thank you! Visit again">

        <button class="btn-primary mt-6 min-h-[44px] w-full">Save Design</button>
        @if($sample)
            <a href="{{ route('tenant.invoices.print', [$tenant, $sample]) }}" class="btn-secondary mt-2 min-h-[44px] w-full">Preview real invoice {{ $sample->invoice_no }}</a>
        @endif
    </form>

    {{-- live preview --}}
    <div class="lg:col-span-3">
        <p class="kpi-label mb-2 uppercase tracking-wider">Live preview</p>

        {{-- modern --}}
        <div x-show="template === 'modern'" class="card overflow-hidden">
            <div class="h-1.5" :style="`background:${color}`"></div>
            <div class="p-6 sm:p-8 pb-0">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div class="flex items-center gap-3">
                        <img x-show="show_logo" src="{{ asset('images/logo-mark.png') }}" class="h-12 w-12 rounded-lg border border-slate-200 object-contain bg-white p-0.5">
                        <div><p class="text-xl font-bold text-slate-900">{{ $tenant->name }}</p>
                        <p x-show="show_phone" class="text-sm text-slate-500">{{ $tenant->city }} · {{ $tenant->phone }}</p></div>
                    </div>
                    <div class="text-right"><p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Tax Invoice</p>
                    <p class="text-lg font-bold text-slate-900">INV-1001</p></div>
                </div>
            </div>
            <div class="p-6 sm:p-8">@include('tenant.invoices._preview-items')</div>
            <p class="px-8 pb-6 text-center text-sm text-slate-500" x-text="footer"></p>
        </div>

        {{-- classic --}}
        <div x-show="template === 'classic'" class="card p-6 sm:p-8 border-t-4" :style="`border-color:${color}`">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <img x-show="show_logo" src="{{ asset('images/logo-mark.png') }}" class="h-12 w-12 rounded object-contain bg-white p-0.5 mb-2">
                    <p class="text-2xl font-bold" :style="`color:${color}`">{{ $tenant->name }}</p>
                    <p x-show="show_phone" class="text-sm text-slate-500">{{ $tenant->address }}<br>{{ $tenant->city }} · {{ $tenant->phone }}</p>
                    <p x-show="show_gst" class="text-sm text-slate-500">GSTIN: {{ $tenant->gst_number ?? '24XXXXX0000X1Z5' }}</p>
                </div>
                <div class="text-right"><p class="section-title">TAX INVOICE</p><p class="text-sm text-slate-500">INV-1001<br>{{ now()->format('d M Y') }}</p></div>
            </div>
            <hr class="my-5">
            @include('tenant.invoices._preview-items')
            <p class="mt-6 text-center text-sm text-slate-500" x-text="footer"></p>
        </div>

        {{-- thermal --}}
        <div x-show="template === 'thermal'" class="card mx-auto w-full max-w-[300px] p-5 font-mono text-[13px] leading-relaxed text-slate-800">
            <div class="text-center">
                <img x-show="show_logo" src="{{ asset('images/logo-mark.png') }}" class="h-12 w-12 rounded object-contain bg-white p-0.5 mx-auto mb-1">
                <p class="font-bold text-base">{{ strtoupper($tenant->name) }}</p>
                <p x-show="show_phone">{{ $tenant->city }} · {{ $tenant->phone }}</p>
                <p x-show="show_gst">GSTIN {{ $tenant->gst_number ?? '24XXXXX0000X1Z5' }}</p>
            </div>
            <p class="border-y border-dashed my-3 py-1">INV-1001 · {{ now()->format('d/m/Y h:i A') }}</p>
            <div class="space-y-1">
                <p class="flex justify-between"><span>Chocolate Cake x1</span><span>550</span></p>
                <p class="flex justify-between"><span>Veg Puff x2</span><span>50</span></p>
                <p class="flex justify-between"><span>Cold Coffee x1</span><span>120</span></p>
            </div>
            <p class="border-y border-dashed my-3 py-1 flex justify-between font-bold"><span>TOTAL</span><span>₹756</span></p>
            <p class="text-center" x-text="footer"></p>
        </div>
    </div>
</div>
@endsection
@push('scripts')<script>
const savedDesign = @json($designJson);
function designer() {
    const d = savedDesign;
    return {
        template: d.template, color: d.color, footer: d.footer,
        show_logo: !!d.show_logo, show_gst: !!d.show_gst, show_phone: !!d.show_phone,
    };
}
</script>@endpush
