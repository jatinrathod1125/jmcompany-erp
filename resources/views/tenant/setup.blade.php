@extends('layouts.app')
@section('title', 'Setup Wizard')
@section('content')
<div class="min-h-screen bg-slate-50 py-8 px-4 sm:py-10">
    <div class="max-w-3xl mx-auto">
        <div class="flex items-center gap-3">
            <img src="{{ asset('images/logo-mark.png') }}" class="h-12 w-12 rounded-xl border border-slate-200 object-contain bg-white p-0.5" alt="">
            <div>
                <h1 class="page-title">Set up {{ $tenant->name }}</h1>
                <p class="text-sm text-slate-500">Your URL: <span class="font-mono text-indigo-600">/{{ $tenant->slug }}</span> · 3 quick steps</p>
            </div>
        </div>

        <form method="POST" action="{{ route('tenant.setup.store', $tenant) }}" enctype="multipart/form-data"
              class="card mt-6 p-6 sm:p-8" x-data="{ step: 1, type: '{{ old('business_type', $tenant->business_type) }}', color: '{{ old('theme_color', $tenant->theme_color) }}' }">
            @csrf

            {{-- step indicator --}}
            <div class="flex items-center gap-2 mb-8">
                @foreach(['Business Type', 'Business Details', 'Branding'] as $i => $label)
                    <div class="flex items-center gap-2 {{ $i < 2 ? 'flex-1' : '' }}">
                        <span class="h-9 w-9 rounded-full grid place-items-center font-bold text-sm transition"
                              :class="step >= {{ $i + 1 }} ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-500'">{{ $i + 1 }}</span>
                        <span class="hidden sm:block text-sm font-semibold" :class="step === {{ $i + 1 }} ? 'text-slate-800' : 'text-slate-400'">{{ $label }}</span>
                        @if($i < 2)<span class="flex-1 h-1 rounded bg-slate-100 mx-1 overflow-hidden"><span class="block h-full bg-indigo-600 transition-all" :style="step > {{ $i + 1 }} ? 'width:100%' : 'width:0'"></span></span>@endif
                    </div>
                @endforeach
            </div>

            {{-- step 1: business type --}}
            <div x-show="step === 1">
                <h2 class="section-title">What type of business is this?</h2>
                <p class="text-sm text-slate-500 mt-1">We will load sample products and settings for your type.</p>
                <input type="hidden" name="business_type" x-model="type">
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 mt-5">
                    @foreach(['bakery' => ['Bakery', 'gift'], 'cafe' => ['Cafe', 'store'], 'restaurant' => ['Restaurant', 'store'],
                              'salon' => ['Salon', 'sparkles'], 'kirana' => ['Kirana', 'cart'], 'pharmacy' => ['Pharmacy', 'check']] as $value => [$label, $icon])
                        <button type="button" @click="type = '{{ $value }}'"
                                class="min-h-[44px] rounded-xl border p-4 text-left transition hover:border-indigo-300 sm:p-5"
                                :class="type === '{{ $value }}' ? 'border-indigo-600 bg-indigo-50 ring-1 ring-indigo-600' : 'border-slate-200 bg-white'">
                            <span class="grid h-10 w-10 place-items-center rounded-lg bg-indigo-50 text-indigo-600 ring-1 ring-inset ring-indigo-600/10">@include('partials.icon', ['name' => $icon, 'class' => 'h-5 w-5'])</span>
                            <span class="mt-3 block text-sm font-semibold text-slate-900">{{ $label }}</span>
                        </button>
                    @endforeach
                </div>
            </div>

            {{-- step 2: details --}}
            <div x-show="step === 2" class="space-y-4">
                <h2 class="section-title">Business details</h2>
                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label class="label">Phone</label>
                        <input name="phone" value="{{ old('phone', $tenant->phone) }}" class="input" placeholder="98765 43210">
                    </div>
                    <div>
                        <label class="label">City</label>
                        <input name="city" value="{{ old('city', $tenant->city) }}" class="input" placeholder="Morbi">
                    </div>
                </div>
                <div>
                    <label class="label">Address</label>
                    <input name="address" value="{{ old('address', $tenant->address) }}" class="input" placeholder="Shop no, street, area">
                </div>
                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label class="label">GST number (optional)</label>
                        <input name="gst_number" value="{{ old('gst_number', $tenant->gst_number) }}" class="input" placeholder="24ABCDE1234F1Z5">
                    </div>
                    <div>
                        <label class="label">Default tax %</label>
                        <input name="tax_percent" type="number" step="0.01" min="0" max="50"
                               value="{{ old('tax_percent', $tenant->tax_percent) }}" class="input">
                    </div>
                </div>
            </div>

            {{-- step 3: branding --}}
            <div x-show="step === 3" class="space-y-5">
                <h2 class="section-title">Branding</h2>
                <div>
                    <label class="label">Business logo (optional)</label>
                    <input name="logo" type="file" accept="image/*" class="input">
                    @error('logo') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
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
                <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 text-sm text-slate-700">
                    On finish we add sample <span class="font-bold" x-text="type"></span> products and 7 days demo
                    sales, so your dashboard looks alive from minute one.
                </div>
            </div>

            {{-- nav buttons --}}
            <div class="flex items-center gap-3 mt-8">
                <button type="button" x-show="step > 1" @click="step--" class="btn-secondary min-h-[44px]">Back</button>
                <button type="button" x-show="step < 3" @click="step++" class="btn-primary ml-auto min-h-[44px]">Continue @include('partials.icon', ['name' => 'arrow', 'class' => 'h-4 w-4'])</button>
                <button type="submit" x-show="step === 3" class="btn-primary ml-auto min-h-[44px] !px-8">@include('partials.icon', ['name' => 'check', 'class' => 'h-4 w-4']) Finish Setup</button>
            </div>
        </form>
    </div>
</div>
@endsection
