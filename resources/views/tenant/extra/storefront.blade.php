@extends('layouts.tenant')
@section('title', 'Public Storefront')
@section('heading', '🛍️ Public Storefront (65)')
@section('content')

<div class="grid lg:grid-cols-2 gap-5">
    <div class="card p-6">
        <h3 class="font-extrabold text-lg">Your online store is live 🎉</h3>
        <p class="text-sm text-slate-500 mt-2">
            Customers open your store link, add items to cart and send the order
            straight to your WhatsApp — no login, no commission.
        </p>
        <div class="flex gap-2 mt-5">
            <input id="store-url" readonly value="{{ $storeUrl }}" class="input flex-1 text-sm">
            <button onclick="navigator.clipboard.writeText(document.getElementById('store-url').value); Swal.fire('Copied!', 'Store link copied', 'success')"
                    class="btn-primary shrink-0">Copy</button>
        </div>
        <div class="flex flex-wrap gap-3 mt-4">
            <a href="{{ $storeUrl }}" target="_blank" class="btn-primary">Open store ↗</a>
            <a href="https://wa.me/?text={{ urlencode('Order online from ' . $tenant->name . ': ' . $storeUrl) }}"
               target="_blank" class="btn-ghost">Share on WhatsApp</a>
        </div>
        <p class="text-xs text-slate-400 mt-4">
            Orders come to WhatsApp number <b>{{ $tenant->phone ?? '— set phone in Settings' }}</b>.
            Products shown = available items from your menu.
        </p>
    </div>
    <div class="card p-6 text-center">
        <h3 class="font-extrabold text-lg">Store QR code</h3>
        <p class="text-sm text-slate-500 mt-1">Print and stick it on your counter / packaging.</p>
        <img src="https://api.qrserver.com/v1/create-qr-code/?size=240x240&data={{ urlencode($storeUrl) }}"
             alt="Store QR" class="mx-auto mt-5 rounded-2xl border border-slate-100">
        <p class="text-xs font-mono text-indigo-600 mt-3">{{ $storeUrl }}</p>
    </div>
</div>
@endsection
