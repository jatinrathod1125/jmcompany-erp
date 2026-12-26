@extends('layouts.tenant')
@section('title', 'QR Menu')
@section('heading', 'QR Menu')
@section('content')

<div class="grid items-start gap-5 lg:grid-cols-2">
    {{-- printable QR card --}}
    <div class="card p-6 text-center" id="qr-print-card">
        <span class="mx-auto grid h-11 w-11 place-items-center rounded-full bg-indigo-50 text-indigo-600">
            @include('partials.icon', ['name' => 'qr', 'class' => 'h-5 w-5'])
        </span>
        <h3 class="section-title mt-3">Your table QR code</h3>
        <p class="mx-auto mt-1 max-w-sm text-sm leading-relaxed text-slate-500">
            Print and stick on tables or the counter. Customers scan and see the live menu — prices update automatically.
        </p>

        <div class="mt-5 inline-block rounded-2xl border border-slate-200 bg-white p-4 shadow-sm ring-1 ring-slate-100">
            <img loading="lazy" decoding="async" src="{{ $qrImage }}" alt="QR code for {{ $tenant->name }} menu" class="h-64 w-64">
        </div>

        <p class="mt-4 font-bold text-slate-900">{{ $tenant->name }}</p>
        <p class="mx-auto mt-2 max-w-md break-all rounded-lg bg-slate-50 px-3 py-2 font-mono text-[13px] text-indigo-700 ring-1 ring-inset ring-slate-200">{{ $menuUrl }}</p>

        <div class="mt-5 flex flex-wrap justify-center gap-2 print:hidden">
            <button onclick="window.print()" class="btn-primary">
                @include('partials.icon', ['name' => 'document', 'class' => 'h-4 w-4']) Print QR
            </button>
            <a href="{{ $menuUrl }}" target="_blank" class="btn-secondary">
                Open customer menu @include('partials.icon', ['name' => 'arrow', 'class' => 'h-4 w-4'])
            </a>
            <button class="btn-secondary" onclick="navigator.clipboard.writeText('{{ $menuUrl }}'); Swal.fire({icon:'success',title:'Link copied',timer:1200,showConfirmButton:false})">
                Copy link
            </button>
        </div>
    </div>

    {{-- how it works --}}
    <div class="space-y-5">
        <div class="card p-6">
            <h3 class="section-title">How it works</h3>
            <ol class="mt-4 space-y-4 text-sm leading-relaxed text-slate-600">
                <li class="flex gap-3">
                    <span class="grid h-7 w-7 shrink-0 place-items-center rounded-full bg-indigo-600 text-[13px] font-bold text-white">1</span>
                    <span><b class="font-semibold text-slate-900">Customer scans the QR</b> with their phone camera — no app, no login.</span>
                </li>
                <li class="flex gap-3">
                    <span class="grid h-7 w-7 shrink-0 place-items-center rounded-full bg-indigo-600 text-[13px] font-bold text-white">2</span>
                    <span><b class="font-semibold text-slate-900">Menu opens instantly</b> with your categories, photos, veg / non-veg marks, variants and combos.</span>
                </li>
                <li class="flex gap-3">
                    <span class="grid h-7 w-7 shrink-0 place-items-center rounded-full bg-indigo-600 text-[13px] font-bold text-white">3</span>
                    <span><b class="font-semibold text-slate-900">Sold-out items disappear</b> automatically when you toggle availability in Products.</span>
                </li>
                <li class="flex gap-3">
                    <span class="grid h-7 w-7 shrink-0 place-items-center rounded-full bg-indigo-600 text-[13px] font-bold text-white">4</span>
                    <span><b class="font-semibold text-slate-900">Share the same link</b> on WhatsApp or your Instagram bio as your digital menu.</span>
                </li>
            </ol>
        </div>

        <div class="card flex items-start gap-3 p-5">
            <span class="grid h-10 w-10 shrink-0 place-items-center rounded-lg bg-amber-50 text-amber-600">
                @include('partials.icon', ['name' => 'sparkles', 'class' => 'h-5 w-5'])
            </span>
            <div class="text-sm leading-relaxed text-slate-600">
                <p class="font-semibold text-slate-900">Printing tip</p>
                <p class="mt-0.5">Print at a size customers can scan from a seated distance, and test one scan yourself before sticking it on every table.</p>
            </div>
        </div>
    </div>
</div>

<style>
    @media print {
        body * { visibility: hidden; }
        #qr-print-card, #qr-print-card * { visibility: visible; }
        #qr-print-card { position: absolute; inset: 0 auto auto 0; width: 100%; border: 0; box-shadow: none; }
    }
</style>
@endsection
