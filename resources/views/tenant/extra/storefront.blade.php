@extends('layouts.tenant')
@section('title', 'Public Storefront')
@section('heading', 'Public Storefront')
@section('content')

<div class="grid lg:grid-cols-2 gap-5">
    <div class="card p-6">
        <h3 class="section-title">Your online store is live</h3>
        <p class="text-sm text-slate-500 mt-2">
            Customers open your store link, add items to cart and send the order
            straight to your WhatsApp — no login, no commission.
        </p>
        <div class="flex gap-2 mt-5">
            <input id="store-url" readonly value="{{ $storeUrl }}" class="input flex-1 text-sm min-h-[44px]">
            <button onclick="navigator.clipboard.writeText(document.getElementById('store-url').value); Swal.fire('Copied!', 'Store link copied', 'success')"
                    class="btn-primary shrink-0 min-h-[44px]">Copy</button>
        </div>
        <div class="flex flex-wrap gap-3 mt-4">
            <a href="{{ $storeUrl }}" target="_blank" rel="noopener" class="btn-primary min-h-[44px]">Open store
                @include('partials.icon', ['name' => 'arrow', 'class' => 'h-4 w-4'])</a>
            <a href="https://wa.me/?text={{ urlencode('Order online from ' . $tenant->name . ': ' . $storeUrl) }}"
               target="_blank" class="btn-secondary min-h-[44px]">Share on WhatsApp</a>
        </div>
        <p class="text-xs text-slate-500 mt-4">
            Orders come to WhatsApp number <span class="font-semibold text-slate-900">{{ $tenant->phone ?? '— set phone in Settings' }}</span>.
            Products shown = available items from your menu.
        </p>
    </div>
    <div class="card p-6 text-center">
        <h3 class="section-title">Store QR code</h3>
        <p class="text-sm text-slate-500 mt-1">Print and stick it on your counter / packaging.</p>
        @php $qrUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=480x480&margin=12&data=' . urlencode($storeUrl); @endphp
        <img decoding="async" src="{{ $qrUrl }}" width="240" height="240" loading="lazy"
             alt="QR code for {{ $tenant->name }} online store"
             class="mx-auto mt-5 h-60 w-60 rounded-xl border border-slate-200 bg-white p-2">
        <p class="text-xs font-mono text-indigo-700 mt-3 break-all">{{ $storeUrl }}</p>
    </div>
</div>
@endsection
