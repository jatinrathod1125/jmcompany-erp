@extends('layouts.tenant')
@section('title', $staff ? 'Edit Staff' : 'Add Staff')
@section('heading', $staff ? 'Edit Staff Member' : 'Add Staff Member')
@section('content')
<form method="POST" class="card p-6 sm:p-8 max-w-2xl"
      action="{{ $staff ? route('tenant.staff.update', [$tenant, $staff]) : route('tenant.staff.store', $tenant) }}">
    @csrf
    @if($staff) @method('PUT') @endif

    <div class="grid sm:grid-cols-2 gap-4">
        <div>
            <label class="label">Name</label>
            <input name="name" value="{{ old('name', $staff?->name) }}" required class="input">
            @error('name') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="label">Email</label>
            <input name="email" type="email" value="{{ old('email', $staff?->email) }}" required class="input">
            @error('email') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="label">Phone</label>
            <input name="phone" value="{{ old('phone', $staff?->phone) }}" class="input">
        </div>
        <div>
            <label class="label">Role</label>
            <select name="role" class="input" required>
                @foreach(['owner', 'manager', 'cashier', 'kitchen'] as $role)
                    <option value="{{ $role }}" @selected(old('role', $staff?->role) === $role)>{{ ucfirst($role) }}</option>
                @endforeach
            </select>
        </div>
        <div class="sm:col-span-2">
            <label class="label">Password {{ $staff ? '(leave blank to keep old)' : '' }}</label>
            <input name="password" type="password" class="input" {{ $staff ? '' : 'required' }}>
            @error('password') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
        </div>
    </div>

    <div class="flex gap-3 mt-7">
        <button class="btn-primary">{{ $staff ? 'Save Changes' : 'Add Staff' }}</button>
        <a href="{{ route('tenant.staff.index', $tenant) }}" class="btn-ghost">Cancel</a>
    </div>
</form>
@endsection
