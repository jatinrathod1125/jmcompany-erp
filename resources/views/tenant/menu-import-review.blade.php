@extends('layouts.tenant')
@section('title', 'Review Import')
@section('heading', 'Review imported items')
@section('content')

<form method="POST" action="{{ route('tenant.menu-import.confirm', $tenant) }}" class="card p-5 sm:p-6">
    @csrf
    <div class="flex flex-wrap items-center gap-3">
        <div>
            <h3 class="section-title">{{ count($items) }} items found</h3>
            <p class="text-sm text-slate-500">Check names and prices, untick anything wrong, then import.</p>
        </div>
        <button class="btn-primary ml-auto min-h-[44px]">Import Selected Products</button>
    </div>

    <div class="overflow-x-auto mt-5">
        <table class="w-full text-sm min-w-[680px]">
            <thead>
                <tr><th class="th">Add?</th><th class="th">Product</th>
                    <th class="th">Category</th><th class="th">Price ₹</th><th class="th">Type</th></tr>
            </thead>
            <tbody>
            @foreach($items as $i => $item)
                <tr>
                    <td class="td"><input type="checkbox" name="items[{{ $i }}][include]" value="1" checked class="h-5 w-5 rounded border-slate-300 accent-indigo-600"></td>
                    <td class="td"><input name="items[{{ $i }}][name]" value="{{ $item['name'] }}" required class="input !py-2 font-semibold"></td>
                    <td class="td"><input name="items[{{ $i }}][category]" value="{{ $item['category'] }}" class="input !py-2"></td>
                    <td class="td"><input name="items[{{ $i }}][price]" type="number" step="0.01" min="0" value="{{ $item['price'] }}" required class="input !py-2 !w-28"></td>
                    <td class="td">
                        <select name="items[{{ $i }}][food_type]" class="input !py-2 !w-auto">
                            @foreach(['veg' => 'Veg', 'non_veg' => 'Non-veg', 'egg' => 'Egg'] as $value => $label)
                                <option value="{{ $value }}" @selected($item['food_type'] === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>

    <div class="mt-5 flex flex-wrap gap-3">
        <button class="btn-primary min-h-[44px]">Import Selected Products</button>
        <a href="{{ route('tenant.menu-import', $tenant) }}" class="btn-secondary min-h-[44px]">Start again</a>
    </div>
</form>
@endsection
