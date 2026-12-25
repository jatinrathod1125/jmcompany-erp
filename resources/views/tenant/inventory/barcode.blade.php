@extends('layouts.tenant')
@section('title', 'Barcode Labels')
@section('heading', 'Barcode Labels')
@section('content')

<div class="flex flex-wrap gap-3 items-center mb-5 print:hidden">
 <p class="text-sm text-slate-500">Code128 labels for every product. Print and stick on shelf / packet.</p>
 <button onclick="window.print()" class="btn-primary ml-auto min-h-[44px]">@include('partials.icon', ['name' => 'document', 'class' => 'h-4 w-4']) Print Labels</button>
</div>
<div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-4 gap-4">
@foreach($products as $p)
 <div class="card p-4 text-center break-inside-avoid print:shadow-none">
  <p class="font-semibold text-sm text-slate-900 truncate">{{ $tenant->name }}</p>
  <p class="font-semibold text-sm truncate">{{ $p->name }}</p>
  <svg class="barcode mx-auto mt-2 max-w-full" data-code="{{ $p->barcode }}"></svg>
  <p class="font-semibold text-slate-900 tabular-nums mt-1">₹{{ number_format($p->price) }}</p>
 </div>
@endforeach
</div>
@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.6/dist/JsBarcode.all.min.js"></script>
<script>
document.querySelectorAll('.barcode').forEach(function(el){
  JsBarcode(el, el.dataset.code, {format:'CODE128', width:1.6, height:48, fontSize:12, margin:2});
});
</script>
@endpush
@endsection
