@extends('layouts.tenant')
@section('title', $staff ? 'Edit Staff' : 'Add Staff')
@section('heading', $staff ? 'Edit Staff Member' : 'Add Staff Member')
@section('content')
@php $preview = \App\Support\Permissions::preview(); @endphp
<form method="POST" class="card p-5 sm:p-6 max-w-2xl" x-data="{ role: {{ \Illuminate\Support\Js::from(old('role', $staff?->role ?? 'cashier')) }}, preview: {{ \Illuminate\Support\Js::from($preview) }} }"
      action="{{ $staff ? route('tenant.staff.update', [$tenant, $staff]) : route('tenant.staff.store', $tenant) }}">
    @csrf
    @if($staff) @method('PUT') @endif

    <div class="grid sm:grid-cols-2 gap-4">
        <div>
            <label class="label">Name</label>
            <input name="name" value="{{ old('name', $staff?->name) }}" required class="input min-h-[44px]">
            @error('name') <p class="text-sm text-rose-600 mt-1">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="label">Email</label>
            <input name="email" type="email" value="{{ old('email', $staff?->email) }}" required class="input min-h-[44px]">
            @error('email') <p class="text-sm text-rose-600 mt-1">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="label">Phone</label>
            <input name="phone" value="{{ old('phone', $staff?->phone) }}" class="input min-h-[44px]">
        </div>
        <div>
            <label class="label">Role</label>
            <select name="role" x-model="role" class="input min-h-[44px]" required>
                @foreach($assignableRoles as $role)
                    <option value="{{ $role }}">{{ ucfirst($role) }}</option>
                @endforeach
            </select>
            @unless(auth()->user()->hasRole('owner'))
                <p class="mt-1 text-[13px] text-slate-500">Only an owner can create another owner.</p>
            @endunless
        </div>
        <div class="sm:col-span-2">
            <label class="label">Password {{ $staff ? '(leave blank to keep old)' : '' }}</label>
            <input name="password" type="password" class="input min-h-[44px]" {{ $staff ? '' : 'required' }}>
            @error('password') <p class="text-sm text-rose-600 mt-1">{{ $message }}</p> @enderror
        </div>
    </div>

    {{-- live permission preview for the selected role --}}
    <div class="mt-6 rounded-xl border border-slate-200 bg-slate-50 p-4">
        <p class="text-sm font-semibold text-slate-900">
            <span x-text="preview[role].label"></span> permissions
            <span class="font-normal text-slate-500" x-text="'— ' + preview[role].description"></span>
        </p>
        <div class="mt-3 grid gap-4 sm:grid-cols-2">
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-wider text-emerald-600">Can do (<span x-text="preview[role].can.length"></span>)</p>
                <ul class="mt-1.5 space-y-1 text-[13px] text-slate-600">
                    <template x-for="item in preview[role].can" :key="item">
                        <li class="flex gap-1.5"><span class="text-emerald-500">@include('partials.icon', ['name' => 'check', 'class' => 'h-4 w-4'])</span><span x-text="item"></span></li>
                    </template>
                </ul>
            </div>
            <div x-show="preview[role].cannot.length">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-rose-500">Cannot do (<span x-text="preview[role].cannot.length"></span>)</p>
                <ul class="mt-1.5 space-y-1 text-[13px] text-slate-600">
                    <template x-for="item in preview[role].cannot" :key="item">
                        <li class="flex gap-1.5"><span class="text-rose-400">@include('partials.icon', ['name' => 'x', 'class' => 'h-4 w-4'])</span><span x-text="item"></span></li>
                    </template>
                </ul>
            </div>
        </div>
    </div>

    <div class="flex gap-3 mt-7">
        <button class="btn-primary min-h-[44px]">{{ $staff ? 'Save Changes' : 'Add Staff' }}</button>
        <a href="{{ route('tenant.staff.index', $tenant) }}" class="btn-ghost min-h-[44px]">Cancel</a>
    </div>
</form>
@endsection
