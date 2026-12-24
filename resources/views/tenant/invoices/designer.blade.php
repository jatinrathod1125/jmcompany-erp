@extends('layouts.tenant')
@section('title', 'Invoice Designer')
@section('heading', '🎨 Invoice Designer')
@section('content')

@php $designJson = $design; @endphp

<div class="grid lg:grid-cols-5 gap-5 items-start" x-data="designer()">
    {{-- controls --}}
    <form method="POST" action="{{ route('tenant.invoice-designer.update', $tenant) }}" class="card p-5 lg:col-span-2">
        @csrf @method('PUT')
        <h3 class="font-extrabold text-lg">Design your invoice</h3>
        <p class="text-sm text-slate-500 mt-1">Change karo, preview tarat dekhase.</p>

        <label class="label mt-5">Template</label>
        <div class="grid grid-cols-3 gap-2">
            @foreach(['modern' => '✨ Modern', 'classic' => '📄 Classic', 'thermal' => '🧾 Thermal'] as $value => $label)
                <label class="cursor-pointer">
                    <input type="radio" name="template" value="{{ $value }}" x-model="template" class="peer sr-only">
                    <span class="block text-center text-sm font-bold rounded-xl border border-slate-200 py-2.5 peer-checked:border-indigo-500 peer-checked:bg-indigo-50 peer-checked:text-indigo-600">{{ $label }}</span>
                </label>
            @endforeach
        </div>

        <label class="label mt-5">Brand color</label>
        <div class="flex items-center gap-2">
            @foreach(['#4f46e5', '#0891b2', '#059669', '#dc2626', '#d97706', '#db2777', '#0f172a'] as $color)
                <button type="button" @click="color = '{{ $color }}'"
                        class="h-9 w-9 rounded-full ring-offset-2 transition" style="background:{{ $color }}"
                        :class="color === '{{ $color }}' && 'ring-2 ring-slate-400 scale-110'"></button>
            @endforeach
            <input type="color" name="color" x-model="color" class="h-9 w-12 cursor-pointer rounded-lg border border-slate-200">
        </div>

        <div class="mt-5 space-y-3">
            @foreach(['show_logo' => 'Show logo', 'show_gst' => 'Show GSTIN + GST breakup', 'show_phone' => 'Show phone / address'] as $key => $label)
                <label class="flex items-center justify-between gap-3 cursor-pointer">
                    <span class="text-sm font-semibold">{{ $label }}</span>
                    <input type="checkbox" name="{{ $key }}" value="1" x-model="{{ $key }}" class="h-5 w-5 accent-indigo-600">
                </label>
            @endforeach
        </div>

        <label class="label mt-5">Footer note</label>
        <input name="footer" x-model="footer" maxlength="150" class="input" placeholder="Thank you! Visit again 🙏">

        <button class="btn-primary w-full mt-6">Save Design</button>
        @if($sample)
            <a href="{{ route('tenant.invoices.print', [$tenant, $sample]) }}" class="btn-ghost w-full mt-2">Preview real invoice {{ $sample->invoice_no }}</a>
        @endif
    </form>

    {{-- live preview --}}
    <div class="lg:col-span-3">
        <p class="text-xs font-bold uppercase tracking-widest text-slate-400 mb-2">Live preview</p>

        {{-- modern --}}
        <div x-show="template === 'modern'" class="bg-white rounded-3xl shadow-xl overflow-hidden">
            <div class="p-6 sm:p-8 text-white" :style="`background:linear-gradient(120deg, ${color}, #06b6d4)`">
                <div class="flex items-start justify-between gap-4">
                    <div class="flex items-center gap-3">
                        <img x-show="show_logo" src="{{ asset('images/logo.webp') }}" class="h-12 w-12 rounded-xl object-cover bg-white">
                        <div><p class="text-xl font-extrabold">{{ $tenant->name }}</p>
                        <p x-show="show_phone" class="text-white/80 text-sm">{{ $tenant->city }} · {{ $tenant->phone }}</p></div>
                    </div>
                    <div class="text-right"><p class="text-xs uppercase tracking-widest text-white/70">Tax Invoice</p>
                    <p class="font-extrabold text-lg">INV-1001</p></div>
                </div>
            </div>
            <div class="p-6 sm:p-8">@include('tenant.invoices._preview-items')</div>
            <p class="px-8 pb-6 text-center text-sm text-slate-500" x-text="footer"></p>
        </div>

        {{-- classic --}}
        <div x-show="template === 'classic'" class="bg-white rounded-lg shadow-xl p-6 sm:p-8 border-t-8" :style="`border-color:${color}`">
            <div class="flex items-start justify-between">
                <div>
                    <img x-show="show_logo" src="{{ asset('images/logo.webp') }}" class="h-12 w-12 rounded object-cover mb-2">
                    <p class="text-2xl font-extrabold" :style="`color:${color}`">{{ $tenant->name }}</p>
                    <p x-show="show_phone" class="text-sm text-slate-500">{{ $tenant->address }}<br>{{ $tenant->city }} · {{ $tenant->phone }}</p>
                    <p x-show="show_gst" class="text-sm text-slate-500">GSTIN: {{ $tenant->gst_number ?? '24XXXXX0000X1Z5' }}</p>
                </div>
                <div class="text-right"><p class="font-extrabold text-lg">TAX INVOICE</p><p class="text-sm text-slate-500">INV-1001<br>{{ now()->format('d M Y') }}</p></div>
            </div>
            <hr class="my-5">
            @include('tenant.invoices._preview-items')
            <p class="mt-6 text-center text-sm text-slate-500" x-text="footer"></p>
        </div>

        {{-- thermal --}}
        <div x-show="template === 'thermal'" class="mx-auto w-[300px] bg-white shadow-xl p-5 font-mono text-[13px] leading-relaxed">
            <div class="text-center">
                <img x-show="show_logo" src="{{ asset('images/logo.webp') }}" class="h-12 w-12 rounded object-cover mx-auto mb-1">
                <p class="font-extrabold text-base">{{ strtoupper($tenant->name) }}</p>
                <p x-show="show_phone">{{ $tenant->city }} · {{ $tenant->phone }}</p>
                <p x-show="show_gst">GSTIN {{ $tenant->gst_number ?? '24XXXXX0000X1Z5' }}</p>
            </div>
            <p class="border-y border-dashed my-3 py-1">INV-1001 · {{ now()->format('d/m/Y h:i A') }}</p>
            <div class="space-y-1">
                <p class="flex justify-between"><span>Chocolate Cake x1</span><span>550</span></p>
                <p class="flex justify-between"><span>Veg Puff x2</span><span>50</span></p>
                <p class="flex justify-between"><span>Cold Coffee x1</span><span>120</span></p>
            </div>
            <p class="border-y border-dashed my-3 py-1 flex justify-between font-extrabold"><span>TOTAL</span><span>₹756</span></p>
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
