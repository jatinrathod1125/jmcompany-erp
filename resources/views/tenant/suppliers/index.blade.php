@extends('layouts.tenant')
@section('title', 'Suppliers')
@section('heading', 'Suppliers')
@section('content')

<div class="grid xl:grid-cols-3 gap-5">
 <div class="card p-5 sm:p-6 h-fit"><h3 class="section-title">Add supplier</h3>
  <form method="POST" action="{{ route('tenant.suppliers.store', $tenant) }}" class="mt-4 space-y-3">@csrf
   <div><label class="label">Name *</label><input name="name" required class="input" placeholder="Shree Traders"></div>
   <div><label class="label">Contact person</label><input name="contact_person" class="input"></div>
   <div class="grid grid-cols-2 gap-3"><div><label class="label">Phone</label><input name="phone" class="input"></div>
   <div><label class="label">GST</label><input name="gst_number" class="input"></div></div>
   <div><label class="label">Email</label><input name="email" type="email" class="input"></div>
   <div><label class="label">Address</label><input name="address" class="input"></div>
   <button class="btn-primary w-full min-h-[44px]">@include('partials.icon', ['name' => 'plus', 'class' => 'h-4 w-4']) Add Supplier</button></form></div>
 <div class="xl:col-span-2 grid sm:grid-cols-2 gap-4 content-start">@forelse($suppliers as $s)
  <div class="card p-5">
   <div class="flex gap-3"><span class="h-11 w-11 shrink-0 rounded-lg bg-indigo-50 text-indigo-700 ring-1 ring-inset ring-indigo-600/20 grid place-items-center font-bold">{{ strtoupper(substr($s->name,0,1)) }}</span>
   <div class="min-w-0"><p class="section-title truncate">{{ $s->name }}</p><p class="text-xs text-slate-400">{{ $s->contact_person }} · {{ $s->phone }}</p></div>
   <span class="badge-indigo ml-auto shrink-0">{{ $s->purchase_orders_count }} PO</span></div>
   <p class="text-sm text-slate-500 mt-3">{{ $s->address }}<br>GST: {{ $s->gst_number ?? '—' }}</p>
   <div class="flex gap-3 mt-4">
    @if($s->phone)<a href="https://wa.me/91{{ preg_replace('/\D/','',$s->phone) }}" target="_blank" class="inline-flex items-center min-h-[44px] font-semibold text-emerald-700 text-sm hover:text-emerald-800">WhatsApp</a>@endif
    <a href="{{ route('tenant.purchases.create', $tenant) }}" class="inline-flex items-center min-h-[44px] font-semibold text-indigo-600 text-sm hover:text-indigo-700">New PO</a>
    <form method="POST" action="{{ route('tenant.suppliers.destroy', [$tenant,$s]) }}" data-confirm="Remove {{ $s->name }}?" class="ml-auto">@csrf @method('DELETE')
     <button class="min-h-[44px] px-2 font-semibold text-rose-600 text-sm hover:text-rose-700">Delete</button></form>
   </div>
   <details class="mt-3"><summary class="flex items-center min-h-[44px] text-sm font-semibold text-slate-600 cursor-pointer">Edit</summary>
    <form method="POST" action="{{ route('tenant.suppliers.update', [$tenant,$s]) }}" class="mt-3 space-y-2">@csrf @method('PUT')
     <input name="name" value="{{ $s->name }}" required class="input"><input name="contact_person" value="{{ $s->contact_person }}" class="input" placeholder="Contact">
     <div class="grid grid-cols-2 gap-2"><input name="phone" value="{{ $s->phone }}" class="input" placeholder="Phone"><input name="gst_number" value="{{ $s->gst_number }}" class="input" placeholder="GST"></div>
     <input name="email" value="{{ $s->email }}" class="input" placeholder="Email"><input name="address" value="{{ $s->address }}" class="input" placeholder="Address">
     <button class="btn-primary w-full min-h-[44px]">Save</button></form></details>
  </div>@empty<div class="card p-8 text-center text-slate-500">No suppliers yet.</div>@endforelse
 </div>
</div>
@endsection
