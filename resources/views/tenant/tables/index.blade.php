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
    <button class="btn-primary min-h-[44px] w-full sm:w-auto">@include('partials.icon', ['name' => 'plus', 'class' => 'h-4 w-4']) Add Table</button>
</form>

<div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-4">
    @forelse($tables as $table)
        @php
            $styles = [
                'free' => ['border-slate-200', 'bg-emerald-500', 'Free', 'badge-green'],
                'occupied' => ['border-slate-200', 'bg-rose-500', 'Occupied', 'badge-red'],
                'reserved' => ['border-slate-200', 'bg-amber-500', 'Reserved', 'badge-amber'],
            ][$table->status];
        @endphp
        <div class="card border p-5 text-center {{ $styles[0] }}">
            <span class="mx-auto grid h-11 w-11 place-items-center rounded-lg bg-slate-50 text-slate-500 ring-1 ring-inset ring-slate-200">@include('partials.icon', ['name' => 'grid', 'class' => 'h-5 w-5'])</span>
            <p class="section-title mt-2">{{ $table->name }}</p>
            <p class="text-xs text-slate-500">{{ $table->capacity }} seats</p>
            <p class="mt-2"><span class="{{ $styles[3] }}"><span class="h-1.5 w-1.5 rounded-full {{ $styles[1] }}"></span>{{ $styles[2] }}</span></p>
            <form method="POST" action="{{ route('tenant.tables.update', [$tenant, $table]) }}" class="mt-3">
                @csrf @method('PUT')
                <select name="status" onchange="this.form.submit()" class="input min-h-[44px] !text-sm font-semibold">
                    @foreach(['free', 'occupied', 'reserved'] as $status)
                        <option value="{{ $status }}" @selected($table->status === $status)>{{ ucfirst($status) }}</option>
                    @endforeach
                </select>
            </form>
            <form method="POST" action="{{ route('tenant.tables.destroy', [$tenant, $table]) }}"
                  onsubmit="return confirm('Delete {{ $table->name }}?')" class="mt-2">
                @csrf @method('DELETE')
                <button class="min-h-[44px] px-2 text-rose-600 text-xs font-semibold hover:text-rose-700">Delete</button>
            </form>
        </div>
    @empty
        <div class="card p-10 text-center text-slate-500 col-span-full">No tables yet.</div>
    @endforelse
</div>
@endsection
