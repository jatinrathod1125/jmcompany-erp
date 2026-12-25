@extends('layouts.tenant')
@section('title', 'Combos')
@section('heading', 'Combos')
@section('content')

<div class="grid lg:grid-cols-5 gap-5" x-data="comboForm()">
    <form method="POST" action="{{ route('tenant.combos.store', $tenant) }}" class="card p-5 lg:col-span-2 h-fit">
        @csrf
        <h3 class="section-title">Create combo</h3>
        <label class="label mt-4">Combo name</label>
        <input name="name" required class="input" placeholder="Family Cake Combo">
        <label class="label mt-3">Combo price ₹</label>
        <input name="price" type="number" step="0.01" min="0" required class="input">
        <label class="label mt-3">Description</label>
        <input name="description" class="input" placeholder="Cake + puff + coffee">

        <label class="label mt-4">Items</label>
        <template x-for="(row, i) in rows" :key="i">
            <div class="flex gap-2 mb-2">
                <select :name="`items[${i}][product_id]`" required class="input !py-2">
                    <option value="">Select product</option>
                    @foreach($products as $product)
                        <option value="{{ $product->id }}">{{ $product->name }} (₹{{ number_format($product->price) }})</option>
                    @endforeach
                </select>
                <input :name="`items[${i}][qty]`" type="number" min="1" value="1" class="input !py-2 !w-20">
                <button type="button" @click="rows.splice(i,1)" class="min-h-[44px] min-w-[44px] text-rose-600 font-semibold px-1" aria-label="Remove item">×</button>
            </div>
        </template>
        <button type="button" @click="rows.push({})" class="inline-flex items-center gap-1 min-h-[44px] text-indigo-600 font-semibold text-sm hover:text-indigo-700">@include('partials.icon', ['name' => 'plus', 'class' => 'h-4 w-4']) Add item</button>
        <button class="btn-primary w-full mt-4 min-h-[44px]">Create Combo</button>
    </form>

    <div class="lg:col-span-3 grid sm:grid-cols-2 gap-4 content-start">
        @forelse($combos as $combo)
            <div class="card p-5">
                <div class="flex items-start justify-between gap-2">
                    <p class="section-title">{{ $combo->name }}</p>
                    <span class="badge-green whitespace-nowrap">
                        Save ₹{{ number_format(max(0, $combo->mrp - $combo->price)) }}
                    </span>
                </div>
                @if($combo->description)<p class="text-sm text-slate-500 mt-1">{{ $combo->description }}</p>@endif
                <ul class="mt-3 text-sm space-y-1">
                    @foreach($combo->items as $item)
                        <li class="flex justify-between"><span>{{ $item->qty }} × {{ $item->product?->name }}</span>
                            <span class="text-slate-400 line-through">₹{{ number_format(($item->product?->price ?? 0) * $item->qty) }}</span></li>
                    @endforeach
                </ul>
                <div class="flex items-center justify-between mt-4">
                    <p class="text-xl font-bold text-slate-900">₹{{ number_format($combo->price) }}</p>
                    <form method="POST" action="{{ route('tenant.combos.destroy', [$tenant, $combo]) }}"
                          onsubmit="return confirm('Delete combo?')">
                        @csrf @method('DELETE')
                        <button class="min-h-[44px] px-2 text-rose-600 font-semibold text-sm hover:text-rose-700">Delete</button>
                    </form>
                </div>
            </div>
        @empty
            <div class="card p-8 text-center text-slate-500 sm:col-span-2">No combos yet. Bundle slow items with bestsellers.</div>
        @endforelse
    </div>
</div>
@endsection

@push('scripts')
<script>function comboForm() { return { rows: [{}] }; }</script>
@endpush
