@extends('layouts.tenant')
@section('title', 'Recipes')
@section('heading', 'Recipes & Costing')
@section('content')

<div class="card overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm min-w-[640px]">
            <thead>
                <tr><th class="th">Product</th><th class="th">Selling price</th>
                    <th class="th">Recipe cost</th><th class="th">Margin</th><th class="th"></th></tr>
            </thead>
            <tbody>
            @forelse($products as $product)
                @php $cost = $product->recipe?->total_cost; @endphp
                <tr class="hover:bg-slate-50">
                    <td class="td font-semibold text-slate-900">{{ $product->name }}</td>
                    <td class="td">₹{{ number_format($product->price) }}</td>
                    <td class="td">{{ $cost !== null ? '₹' . number_format($cost) : '—' }}</td>
                    <td class="td">
                        @if($cost !== null && $product->price > 0)
                            @php $margin = round(($product->price - $cost) / $product->price * 100); @endphp
                            <span class="{{ $margin >= 50 ? 'badge-green' : ($margin >= 25 ? 'badge-amber' : 'badge-red') }}">{{ $margin }}%</span>
                        @else <span class="text-slate-400">add recipe</span> @endif
                    </td>
                    <td class="td text-right">
                        <a href="{{ route('tenant.recipes.edit', [$tenant, $product]) }}" class="inline-flex items-center min-h-[44px] text-indigo-600 font-semibold hover:text-indigo-700">
                            {{ $product->recipe ? 'Edit recipe' : '+ Add recipe' }}</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="td py-10 text-center text-slate-500">No products yet. Add a product first, then its recipe and costing.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
