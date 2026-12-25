@extends('layouts.tenant')
@section('title', 'Recipe')
@section('heading', 'Recipe — ' . $product->name)
@section('content')

<form method="POST" action="{{ route('tenant.recipes.update', [$tenant, $product]) }}"
      class="card p-5 sm:p-6 max-w-3xl" x-data="recipeForm()">
    @csrf @method('PUT')
    <p class="text-sm text-slate-500">Selling price <b class="font-semibold text-slate-900">₹{{ number_format($product->price) }}</b>.
       Add ingredients with cost — margin calculates live.</p>

    <div class="grid grid-cols-12 gap-2 mt-5 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
        <span class="col-span-5">Ingredient</span><span class="col-span-2">Qty</span>
        <span class="col-span-2">Unit</span><span class="col-span-2">Cost ₹</span><span></span>
    </div>
    <template x-for="(row, i) in rows" :key="i">
        <div class="grid grid-cols-12 gap-2 mt-2">
            <input :name="`ingredients[${i}][name]`" x-model="row.name" required class="input !py-2 col-span-5" placeholder="Flour">
            <input :name="`ingredients[${i}][qty]`" x-model="row.qty" class="input !py-2 col-span-2" placeholder="250">
            <input :name="`ingredients[${i}][unit]`" x-model="row.unit" class="input !py-2 col-span-2" placeholder="g">
            <input :name="`ingredients[${i}][cost]`" x-model.number="row.cost" type="number" step="0.01" min="0" class="input !py-2 col-span-2" placeholder="40">
            <button type="button" @click="rows.splice(i,1)" class="min-h-[44px] text-rose-600 font-semibold" aria-label="Remove ingredient">×</button>
        </div>
    </template>
    <button type="button" @click="rows.push({name:'',qty:'',unit:'',cost:0})" class="inline-flex items-center gap-1 min-h-[44px] text-indigo-600 font-semibold text-sm mt-3 hover:text-indigo-700">@include('partials.icon', ['name' => 'plus', 'class' => 'h-4 w-4']) Add ingredient</button>

    <label class="label mt-5">Kitchen notes</label>
    <textarea name="notes" rows="2" class="input" placeholder="Bake at 180°C for 35 min...">{{ $recipe?->notes }}</textarea>

    <div class="flex flex-wrap items-center gap-4 mt-6 rounded-xl border border-slate-200 bg-slate-50 px-5 py-4">
        <p class="font-semibold text-slate-700">Total cost: <span class="font-bold text-slate-900" x-text="'₹' + totalCost"></span></p>
        <p class="font-semibold text-slate-700">Margin: <span class="font-bold text-slate-900" x-text="margin + '%'"></span></p>
        <button class="btn-primary ml-auto min-h-[44px] w-full sm:w-auto">Save Recipe</button>
    </div>
</form>
@endsection

@push('scripts')
<script>
    function recipeForm() {
        return {
            rows: @json($recipe?->ingredients ?? [['name'=>'','qty'=>'','unit'=>'','cost'=>0]]),
            price: {{ $product->price }},
            get totalCost() { return this.rows.reduce((s, r) => s + (parseFloat(r.cost) || 0), 0); },
            get margin() { return this.price ? Math.round((this.price - this.totalCost) / this.price * 100) : 0; },
        };
    }
</script>
@endpush
