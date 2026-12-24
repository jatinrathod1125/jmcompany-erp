@extends('layouts.tenant')
@section('title', 'Staff & Roles')
@section('heading', 'Staff & Roles')
@section('content')
<div class="card p-5 sm:p-6">
    <div class="flex flex-wrap items-center gap-3">
        <div>
            <h2 class="font-extrabold text-lg">Team members</h2>
            <p class="text-sm text-slate-500">{{ $staff->count() }} of {{ $tenant->plan?->max_users ?? 2 }} users on {{ $tenant->plan?->name ?? 'Free' }} plan</p>
        </div>
        <a href="{{ route('tenant.staff.create', $tenant) }}" class="btn-primary ml-auto">+ Add Staff</a>
    </div>

    <div class="mt-5 overflow-x-auto">
        <table class="w-full text-sm min-w-[560px]">
            <thead>
                <tr class="text-left text-xs uppercase tracking-wide text-slate-400 border-b border-slate-100">
                    <th class="py-3 pr-4">Name</th><th class="py-3 pr-4">Email</th>
                    <th class="py-3 pr-4">Role</th><th class="py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach($staff as $member)
                    <tr class="border-b border-slate-50 hover:bg-slate-50">
                        <td class="py-3.5 pr-4">
                            <span class="flex items-center gap-3">
                                <span class="h-9 w-9 rounded-full brand-gradient text-white grid place-items-center font-bold text-xs">
                                    {{ strtoupper(substr($member->name, 0, 1)) }}
                                </span>
                                <span class="font-semibold">{{ $member->name }}</span>
                            </span>
                        </td>
                        <td class="py-3.5 pr-4 text-slate-500">{{ $member->email }}</td>
                        <td class="py-3.5 pr-4">
                            <span class="text-xs font-bold uppercase rounded-full px-2.5 py-1
                                {{ $member->role === 'owner' ? 'bg-indigo-100 text-indigo-700' : 'bg-slate-100 text-slate-600' }}">
                                {{ $member->role }}
                            </span>
                        </td>
                        <td class="py-3.5 text-right whitespace-nowrap">
                            <a href="{{ route('tenant.staff.edit', [$tenant, $member]) }}"
                               class="font-semibold text-indigo-600 hover:text-indigo-800 mr-3">Edit</a>
                            @if($member->id !== auth()->id())
                                <form method="POST" class="inline" data-confirm="Remove {{ $member->name }} from team?"
                                      action="{{ route('tenant.staff.destroy', [$tenant, $member]) }}">
                                    @csrf @method('DELETE')
                                    <button class="font-semibold text-red-600 hover:text-red-800">Delete</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
