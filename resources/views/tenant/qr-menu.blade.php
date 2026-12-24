@extends('layouts.tenant')
@section('title', 'QR Menu')
@section('heading', 'QR Menu')
@section('content')

<div class="grid lg:grid-cols-2 gap-5">
    <div class="card p-6 text-center">
        <h3 class="font-extrabold text-lg">Your table QR code</h3>
        <p class="text-sm text-slate-500 mt-1">Print and stick on tables / counter. Customers scan and see live menu — prices update automatically.</p>
        <div class="inline-block mt-5 rounded-3xl border-4 border-indigo-100 p-3 bg-white">
            <img src="{{ $qrImage }}" alt="QR Menu" class="h-64 w-64">
        </div>
        <p class="font-extrabold mt-3">{{ $tenant->name }}</p>
        <p class="text-sm text-indigo-600 font-semibold break-all">{{ $menuUrl }}</p>
        <div class="flex flex-wrap justify-center gap-3 mt-5">
            <button onclick="window.print()" class="btn-primary">🖨️ Print QR</button>
            <a href="{{ $menuUrl }}" target="_blank" class="btn-ghost">Open customer menu ↗</a>
            <button class="btn-ghost" onclick="navigator.clipboard.writeText('{{ $menuUrl }}'); Swal.fire({icon:'success',title:'Link copied',timer:1200,showConfirmButton:false})">Copy link</button>
        </div>
    </div>

    <div class="card p-6">
        <h3 class="font-extrabold text-lg">How it works</h3>
        <ol class="mt-4 space-y-4 text-sm">
            <li class="flex gap-3"><span class="h-7 w-7 shrink-0 rounded-full brand-gradient text-white grid place-items-center font-bold">1</span>
                Customer scans QR with phone camera — no app, no login.</li>
            <li class="flex gap-3"><span class="h-7 w-7 shrink-0 rounded-full brand-gradient text-white grid place-items-center font-bold">2</span>
                Menu opens with your categories, veg/non-veg marks, variants and combos.</li>
            <li class="flex gap-3"><span class="h-7 w-7 shrink-0 rounded-full brand-gradient text-white grid place-items-center font-bold">3</span>
                Sold-out items disappear automatically when you toggle availability in Products.</li>
            <li class="flex gap-3"><span class="h-7 w-7 shrink-0 rounded-full brand-gradient text-white grid place-items-center font-bold">4</span>
                Share the same link on WhatsApp / Instagram bio as your digital menu.</li>
        </ol>
    </div>
</div>
@endsection
