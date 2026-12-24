@extends('layouts.tenant')
@section('title', 'Categories')
@section('heading', 'Categories')
@section('content')

<div class="grid lg:grid-cols-3 gap-5">
    {{-- add category --}}
    <form method="POST" action="{{ route('tenant.categories.store', $tenant) }}" class="card p-5 h-fit">
        @csrf
        <h3 class="font-extrabold text-lg">Add category</h3>
        <p class="text-sm text-slate-500 mt-1">Menu groups like Cakes, Snacks, Drinks.</p>
        <label class="label mt-4">Name</label>
        <input name="name" required class="input" placeholder="e.g. Cakes">
        <label class="label mt-3">Icon (emoji)</label>
        <input name="icon" class="input" placeholder="🎂" maxlength="8">
        <button class="btn-primary w-full mt-4">+ Add Category</button>
    </form>

    <div class="card p-5 lg:col-span-2">
        <h3 class="font-extrabold text-lg">Your categories <span class="text-slate-400 text-sm">({{ $categories->count() }})</span></h3>
        <div class="mt-4 space-y-3">
            @forelse($categories as $category)
                <div class="flex flex-wrap items-center gap-3 rounded-2xl border border-slate-100 bg-slate-50 px-4 py-3">
                    <span class="h-11 w-11 rounded-xl brand-gradient text-white grid place-items-center text-xl shrink-0">{{ $category->icon ?: '🍽️' }}</span>
                    <form method="POST" action="{{ route('tenant.categories.update', [$tenant, $category]) }}"
                          class="flex flex-1 min-w-[200px] items-center gap-2">
                        @csrf @method('PUT')
                        <input name="name" value="{{ $category->name }}" class="input !py-2 font-semibold">
                        <input name="icon" value="{{ $category->icon }}" class="input !py-2 !w-16 text-center" maxlength="8">
                        <label class="flex items-center gap-1 text-xs font-semibold whitespace-nowrap">
                            <input type="checkbox" name="is_active" value="1" @checked($category->is_active) class="rounded"> Active
                        </label>
                        <button class="btn-ghost !px-3 !py-2 text-sm">Save</button>
                    </form>
                    <span class="text-xs font-bold bg-indigo-50 text-indigo-600 rounded-full px-3 py-1">{{ $category->products_count }} products</span>
                    <form method="POST" action="{{ route('tenant.categories.destroy', [$tenant, $category]) }}"
                          onsubmit="return confirm('Delete this category?')">
                        @csrf @method('DELETE')
                        <button class="text-rose-500 font-bold text-sm">Delete</button>
                    </form>
                </div>
            @empty
                <p class="text-slate-500 text-sm">No categories yet. Add your first one, or use
                    <a class="text-indigo-600 font-bold" href="{{ route('tenant.menu-import', $tenant) }}">AI Menu Import</a>.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
