@extends('layouts.tenant')
@section('title', 'Tables')
@section('heading', 'Tables')
@section('content')

<form method="POST" action="{{ route('tenant.tables.store', $tenant) }}" class="card p-5 mb-5 flex flex-wrap gap-3 items-end">
    @csrf
    <div class="flex-1 min-w-[160px]"><label class="label">Table name</label>
        <input name="name" required class="input" placeholder="Table 7"></div>
    <div><label class="label">Seats</label>
        <input name="capacity" type="number" min="1" max="50" value="4" required class="input !w-28"></div>
    <button class="btn-primary">+ Add Table</button>
</form>

<div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-4">
    @forelse($tables as $table)
        @php
            $styles = [
                'free' => ['bg-emerald-50 border-emerald-200', 'bg-emerald-500', '🟢 Free'],
                'occupied' => ['bg-rose-50 border-rose-200', 'bg-rose-500', '🔴 Occupied'],
                'reserved' => ['bg-amber-50 border-amber-200', 'bg-amber-500', '🟡 Reserved'],
            ][$table->status];
        @endphp
        <div class="rounded-3xl border-2 p-5 text-center {{ $styles[0] }}">
            <p class="text-3xl">🍽️</p>
            <p class="font-extrabold mt-1">{{ $table->name }}</p>
            <p class="text-xs text-slate-500">{{ $table->capacity }} seats</p>
            <p class="text-sm font-bold mt-2">{{ $styles[2] }}</p>
            <form method="POST" action="{{ route('tenant.tables.update', [$tenant, $table]) }}" class="mt-3">
                @csrf @method('PUT')
                <select name="status" onchange="this.form.submit()" class="input !py-1.5 !text-sm font-semibold">
                    @foreach(['free', 'occupied', 'reserved'] as $status)
                        <option value="{{ $status }}" @selected($table->status === $status)>{{ ucfirst($status) }}</option>
                    @endforeach
                </select>
            </form>
            <form method="POST" action="{{ route('tenant.tables.destroy', [$tenant, $table]) }}"
                  onsubmit="return confirm('Delete {{ $table->name }}?')" class="mt-2">
                @csrf @method('DELETE')
                <button class="text-rose-500 text-xs font-bold">Delete</button>
            </form>
        </div>
    @empty
        <div class="card p-10 text-center text-slate-500 col-span-full">No tables yet.</div>
    @endforelse
</div>
@endsection
