@extends('layouts.tenant')
@section('title', 'Add-ons')
@section('heading', 'Add-ons')
@section('content')

<div class="grid lg:grid-cols-3 gap-5">
    <form method="POST" action="{{ route('tenant.addons.store', $tenant) }}" class="card p-5 h-fit">
        @csrf
        <h3 class="section-title">Add add-on</h3>
        <p class="text-sm text-slate-500 mt-1">Extra cheese, gift wrap, candle — shown in POS cart.</p>
        <label class="label mt-4">Name</label>
        <input name="name" required class="input" placeholder="Extra Cheese">
        <label class="label mt-3">Price ₹</label>
        <input name="price" type="number" step="0.01" min="0" required class="input">
        <button class="btn-primary w-full mt-4 min-h-[44px]">@include('partials.icon', ['name' => 'plus', 'class' => 'h-4 w-4']) Add</button>
    </form>

    <div class="card p-5 lg:col-span-2">
        <h3 class="section-title">Your add-ons</h3>
        <div class="mt-4 space-y-3">
            @forelse($addons as $addon)
                <form method="POST" action="{{ route('tenant.addons.update', [$tenant, $addon]) }}"
                      class="flex flex-wrap items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-3">
                    @csrf @method('PUT')
                    <input name="name" value="{{ $addon->name }}" class="input !py-2 flex-1 min-w-[160px] font-semibold">
                    <input name="price" type="number" step="0.01" value="{{ $addon->price }}" class="input !py-2 !w-28">
                    <label class="flex items-center gap-1 text-xs font-semibold">
                        <input type="checkbox" name="is_active" value="1" @checked($addon->is_active) class="rounded"> Active
                    </label>
                    <button class="btn-secondary !px-3 min-h-[44px] text-sm">Save</button>
                    <button form="del-addon-{{ $addon->id }}" class="min-h-[44px] px-2 text-rose-600 font-semibold text-sm hover:text-rose-700">Delete</button>
                </form>
                <form id="del-addon-{{ $addon->id }}" method="POST" class="hidden"
                      action="{{ route('tenant.addons.destroy', [$tenant, $addon]) }}"
                      onsubmit="return confirm('Delete add-on?')">@csrf @method('DELETE')</form>
            @empty
                <p class="text-slate-500 text-sm">No add-ons yet.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
