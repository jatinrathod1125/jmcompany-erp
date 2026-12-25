@extends('layouts.tenant')
@section('title', 'Staff & Roles')
@section('heading', 'Staff & Roles')
@section('content')
<div class="card p-5 sm:p-6">
    <div class="flex flex-wrap items-center gap-3">
        <div>
            <h2 class="section-title">Team members</h2>
            <p class="text-sm text-slate-500">{{ $staff->count() }} of {{ $tenant->plan?->max_users ?? 2 }} users on {{ $tenant->plan?->name ?? 'Free' }} plan</p>
        </div>
        <a href="{{ route('tenant.roles', $tenant) }}" class="btn-secondary ml-auto min-h-[44px]">@include('partials.icon', ['name' => 'eye', 'class' => 'h-4 w-4']) Roles &amp; Permissions</a>
        <a href="{{ route('tenant.staff.create', $tenant) }}" class="btn-primary min-h-[44px]">@include('partials.icon', ['name' => 'plus', 'class' => 'h-4 w-4']) Add Staff</a>
    </div>

    <div class="mt-5 overflow-x-auto">
        <table class="w-full text-sm min-w-[560px]">
            <thead>
                <tr>
                    <th class="th">Name</th><th class="th">Email</th>
                    <th class="th">Role</th><th class="th !text-right">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach($staff as $member)
                    <tr class="transition hover:bg-slate-50">
                        <td class="td">
                            <span class="flex items-center gap-3">
                                <span class="h-9 w-9 rounded-full bg-indigo-600 text-white grid place-items-center font-bold text-xs">
                                    {{ strtoupper(substr($member->name, 0, 1)) }}
                                </span>
                                <span class="font-semibold">{{ $member->name }}</span>
                            </span>
                        </td>
                        <td class="td text-slate-500">{{ $member->email }}</td>
                        <td class="td">
                            <span class="uppercase {{ $member->role === 'owner' ? 'badge-indigo' : 'badge-slate' }}">
                                {{ $member->role }}
                            </span>
                        </td>
                        <td class="td text-right whitespace-nowrap">
                            @if($member->role === 'owner' && ! auth()->user()->hasRole('owner'))
                                <span class="text-[13px] text-slate-400">Owner only</span>
                            @else
                            <a href="{{ route('tenant.staff.edit', [$tenant, $member]) }}"
                               class="inline-flex min-h-[44px] items-center font-semibold text-indigo-600 hover:text-indigo-800 mr-3">Edit</a>
                            @if($member->id !== auth()->id())
                                <form method="POST" class="inline" data-confirm="Remove {{ $member->name }} from team?"
                                      action="{{ route('tenant.staff.destroy', [$tenant, $member]) }}">
                                    @csrf @method('DELETE')
                                    <button class="inline-flex min-h-[44px] items-center font-semibold text-rose-600 hover:text-rose-800">Delete</button>
                                </form>
                            @endif
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
