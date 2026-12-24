@extends('layouts.tenant')
@section('title', 'Recipes')
@section('heading', 'Recipes & Costing')
@section('content')

<div class="card overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm min-w-[640px]">
            <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-400">
                <tr><th class="px-5 py-3">Product</th><th class="px-5 py-3">Selling price</th>
                    <th class="px-5 py-3">Recipe cost</th><th class="px-5 py-3">Margin</th><th class="px-5 py-3"></th></tr>
            </thead>
            <tbody>
            @foreach($products as $product)
                @php $cost = $product->recipe?->total_cost; @endphp
                <tr class="border-t border-slate-100">
                    <td class="px-5 py-3 font-semibold">{{ $product->name }}</td>
                    <td class="px-5 py-3">₹{{ number_format($product->price) }}</td>
                    <td class="px-5 py-3">{{ $cost !== null ? '₹' . number_format($cost) : '—' }}</td>
                    <td class="px-5 py-3">
                        @if($cost !== null && $product->price > 0)
                            @php $margin = round(($product->price - $cost) / $product->price * 100); @endphp
                            <span class="font-bold {{ $margin >= 50 ? 'text-emerald-600' : ($margin >= 25 ? 'text-amber-600' : 'text-rose-600') }}">{{ $margin }}%</span>
                        @else <span class="text-slate-400">add recipe</span> @endif
                    </td>
                    <td class="px-5 py-3 text-right">
                        <a href="{{ route('tenant.recipes.edit', [$tenant, $product]) }}" class="text-indigo-600 font-bold">
                            {{ $product->recipe ? 'Edit recipe' : '+ Add recipe' }}</a>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
