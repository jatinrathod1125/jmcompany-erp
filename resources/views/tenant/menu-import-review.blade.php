@extends('layouts.tenant')
@section('title', 'Review Import')
@section('heading', 'Review imported items')
@section('content')

<form method="POST" action="{{ route('tenant.menu-import.confirm', $tenant) }}" class="card p-5 sm:p-6">
    @csrf
    <div class="flex flex-wrap items-center gap-3">
        <div>
            <h3 class="font-extrabold text-lg">{{ count($items) }} items found 🎉</h3>
            <p class="text-sm text-slate-500">Check names and prices, untick anything wrong, then import.</p>
        </div>
        <button class="btn-primary ml-auto">Import Selected Products</button>
    </div>

    <div class="overflow-x-auto mt-5">
        <table class="w-full text-sm min-w-[680px]">
            <thead class="text-left text-xs uppercase tracking-wide text-slate-400">
                <tr><th class="py-2 pr-2">Add?</th><th class="py-2 pr-2">Product</th>
                    <th class="py-2 pr-2">Category</th><th class="py-2 pr-2">Price ₹</th><th class="py-2">Type</th></tr>
            </thead>
            <tbody>
            @foreach($items as $i => $item)
                <tr class="border-t border-slate-100">
                    <td class="py-2 pr-2"><input type="checkbox" name="items[{{ $i }}][include]" value="1" checked class="rounded h-5 w-5"></td>
                    <td class="py-2 pr-2"><input name="items[{{ $i }}][name]" value="{{ $item['name'] }}" required class="input !py-2 font-semibold"></td>
                    <td class="py-2 pr-2"><input name="items[{{ $i }}][category]" value="{{ $item['category'] }}" class="input !py-2"></td>
                    <td class="py-2 pr-2"><input name="items[{{ $i }}][price]" type="number" step="0.01" min="0" value="{{ $item['price'] }}" required class="input !py-2 !w-28"></td>
                    <td class="py-2">
                        <select name="items[{{ $i }}][food_type]" class="input !py-2 !w-auto">
                            @foreach(['veg' => '🟢 Veg', 'non_veg' => '🔴 Non-veg', 'egg' => '🥚 Egg'] as $value => $label)
                                <option value="{{ $value }}" @selected($item['food_type'] === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>

    <div class="flex gap-3 mt-5">
        <button class="btn-primary">Import Selected Products</button>
        <a href="{{ route('tenant.menu-import', $tenant) }}" class="btn-ghost">Start again</a>
    </div>
</form>
@endsection
