@extends('layouts.tenant')
@section('title', 'New Purchase Order')
@section('heading', 'New Purchase Order')
@section('content')

<div class="card p-5 sm:p-6" x-data="poForm()">
 <form method="POST" action="{{ route('tenant.purchases.store', $tenant) }}">@csrf
  <div class="grid sm:grid-cols-3 gap-4">
   <div><label class="label">Supplier *</label><select name="supplier_id" required class="input">
    <option value="">Select supplier</option>@foreach($suppliers as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select></div>
   <div><label class="label">Expected date</label><input name="expected_date" type="date" class="input"></div>
   <div><label class="label">Notes</label><input name="notes" class="input" placeholder="Urgent delivery"></div>
  </div>
  <h3 class="section-title mt-6 mb-3">Items</h3>
  <template x-for="(row,i) in rows" :key="i"><div class="grid grid-cols-12 gap-2 mb-2">
   <select :name="`items[${i}][product_id]`" required class="input col-span-6 sm:col-span-7" @change="row.cost = $event.target.selectedOptions[0].dataset.cost">
    <option value="">Select product</option>@foreach($products as $p)<option value="{{ $p->id }}" data-cost="{{ $p->cost_price }}">{{ $p->name }} (stock {{ $p->stock_qty ?? 0 }})</option>@endforeach</select>
   <input :name="`items[${i}][qty]`" type="number" min="1" x-model.number="row.qty" required class="input col-span-2" placeholder="Qty">
   <input :name="`items[${i}][cost_price]`" type="number" step="0.01" min="0" x-model.number="row.cost" required class="input col-span-3 sm:col-span-2" placeholder="Cost ₹">
   <button type="button" @click="rows.splice(i,1)" class="col-span-1 min-h-[44px] text-rose-600 font-semibold" aria-label="Remove item">×</button>
  </div></template>
  <button type="button" @click="rows.push({qty:1,cost:0})" class="btn-secondary min-h-[44px] text-sm">@include('partials.icon', ['name' => 'plus', 'class' => 'h-4 w-4']) Add item</button>
  <div class="flex flex-wrap items-center gap-4 mt-6 border-t border-slate-200 pt-5">
   <p class="text-slate-500">Total <span class="text-lg font-bold text-slate-900" x-text="'₹' + total.toLocaleString('en-IN')"></span></p>
   <button class="btn-primary ml-auto min-h-[44px] w-full sm:w-auto">Create Purchase Order</button></div>
 </form>
</div>
@push('scripts')<script>
function poForm(){return{rows:[{qty:10,cost:0}],get total(){return this.rows.reduce((s,r)=>s+(r.qty||0)*(r.cost||0),0)}}}
</script>@endpush
@endsection
