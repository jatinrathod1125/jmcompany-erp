@extends('layouts.app')
@section('title', 'Setup Wizard')
@section('content')
<div class="min-h-screen py-10 px-4"
     style="background: radial-gradient(800px 400px at 90% -5%, rgba(6,182,212,.25), transparent 60%), linear-gradient(160deg,#eef2ff,#f8fafc 55%)">
    <div class="max-w-3xl mx-auto">
        <div class="flex items-center gap-3">
            <img src="{{ asset('images/logo.webp') }}" class="h-12 w-12 rounded-2xl object-cover" alt="">
            <div>
                <h1 class="text-2xl font-extrabold">Set up {{ $tenant->name }}</h1>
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
                        <span class="h-9 w-9 rounded-full grid place-items-center font-extrabold text-sm transition"
                              :class="step >= {{ $i + 1 }} ? 'brand-gradient text-white' : 'bg-slate-100 text-slate-500'">{{ $i + 1 }}</span>
                        <span class="hidden sm:block text-sm font-semibold" :class="step === {{ $i + 1 }} ? 'text-slate-800' : 'text-slate-400'">{{ $label }}</span>
                        @if($i < 2)<span class="flex-1 h-1 rounded bg-slate-100 mx-1 overflow-hidden"><span class="block h-full brand-gradient transition-all" :style="step > {{ $i + 1 }} ? 'width:100%' : 'width:0'"></span></span>@endif
                    </div>
                @endforeach
            </div>

            {{-- step 1: business type --}}
            <div x-show="step === 1">
                <h2 class="font-extrabold text-lg">What type of business is this?</h2>
                <p class="text-sm text-slate-500 mt-1">We will load sample products and settings for your type.</p>
                <input type="hidden" name="business_type" x-model="type">
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 mt-5">
                    @foreach(['bakery' => 'Bakery', 'cafe' => 'Cafe', 'restaurant' => 'Restaurant',
                              'salon' => 'Salon', 'kirana' => 'Kirana', 'pharmacy' => 'Pharmacy'] as $value => $label)
                        <button type="button" @click="type = '{{ $value }}'"
                                class="rounded-2xl border-2 p-5 text-left transition hover:border-indigo-300"
                                :class="type === '{{ $value }}' ? 'border-indigo-500 bg-indigo-50' : 'border-slate-100 bg-white'">
                            <span class="h-10 w-10 rounded-xl brand-gradient text-white grid place-items-center font-extrabold">{{ substr($label, 0, 1) }}</span>
                            <span class="block font-bold mt-3">{{ $label }}</span>
                        </button>
                    @endforeach
                </div>
            </div>

            {{-- step 2: details --}}
            <div x-show="step === 2" class="space-y-4">
                <h2 class="font-extrabold text-lg">Business details</h2>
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
                <h2 class="font-extrabold text-lg">Branding</h2>
                <div>
                    <label class="label">Business logo (optional)</label>
                    <input name="logo" type="file" accept="image/*" class="input">
                    @error('logo') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="label">Theme color</label>
                    <input type="hidden" name="theme_color" x-model="color">
                    <div class="flex gap-3">
                        @foreach(['#4f46e5', '#0891b2', '#059669', '#d97706', '#dc2626', '#7c3aed'] as $color)
                            <button type="button" @click="color = '{{ $color }}'"
                                    class="h-11 w-11 rounded-full ring-offset-2 transition"
                                    :class="color === '{{ $color }}' && 'ring-4 ring-slate-300'"
                                    style="background: {{ $color }}"></button>
                        @endforeach
                    </div>
                </div>
                <div class="rounded-2xl bg-indigo-50 border border-indigo-100 p-4 text-sm text-indigo-900">
                    On finish we add sample <span class="font-bold" x-text="type"></span> products and 7 days demo
                    sales, so your dashboard looks alive from minute one.
                </div>
            </div>

            {{-- nav buttons --}}
            <div class="flex items-center gap-3 mt-8">
                <button type="button" x-show="step > 1" @click="step--" class="btn-ghost">← Back</button>
                <button type="button" x-show="step < 3" @click="step++" class="btn-primary ml-auto">Continue →</button>
                <button type="submit" x-show="step === 3" class="btn-primary ml-auto !px-8">Finish Setup ✓</button>
            </div>
        </form>
    </div>
</div>
@endsection
