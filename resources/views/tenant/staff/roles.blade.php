@extends('layouts.tenant')
@section('title', 'Roles & Permissions')
@section('heading', 'Roles & Permissions')
@section('content')

<div class="card p-5 sm:p-6">
    <div class="flex flex-wrap items-center gap-3">
        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-lg bg-indigo-50 text-indigo-600 ring-1 ring-inset ring-indigo-600/10">@include('partials.icon', ['name' => 'users', 'class' => 'h-5 w-5'])</span>
        <div>
            <h2 class="section-title">Who can do what</h2>
            <p class="text-sm text-slate-500">Every page checks this matrix. The sidebar only shows modules a role can open.</p>
        </div>
        <a href="{{ route('tenant.staff.index', $tenant) }}" class="btn-secondary ml-auto min-h-[44px]">Team members</a>
    </div>

    <div class="mt-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        @foreach($roles as $role => $info)
            <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                <div class="flex items-center gap-2">
                    <span class="{{ $role === 'owner' ? 'badge-indigo' : 'badge-slate' }} uppercase">{{ $info['label'] }}</span>
                    <span class="ml-auto text-sm font-semibold text-slate-900">{{ $counts[$role] ?? 0 }}</span>
                    <span class="text-xs text-slate-500">{{ ($counts[$role] ?? 0) === 1 ? 'person' : 'people' }}</span>
                </div>
                <p class="mt-2 text-[13px] leading-relaxed text-slate-500">{{ $info['description'] }}</p>
                <p class="mt-2 text-[13px] font-medium text-slate-700">
                    {{ count(\App\Support\Permissions::forRole($role)) }} of {{ count(\App\Support\Permissions::all()) }} permissions
                </p>
            </div>
        @endforeach
    </div>
</div>

<div class="card mt-5 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full min-w-[720px] text-sm">
            <thead>
                <tr class="border-b border-slate-200 bg-slate-50">
                    <th class="th">Permission</th>
                    @foreach($roles as $info)
                        <th class="th !text-center">{{ $info['label'] }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach($groups as $group => $permissions)
                    <tr class="border-b border-slate-100 bg-white">
                        <td colspan="5" class="px-4 pb-1 pt-4 text-[11px] font-semibold uppercase tracking-wider text-slate-400">{{ $group }}</td>
                    </tr>
                    @foreach($permissions as $permission => $label)
                        <tr class="border-b border-slate-100 transition hover:bg-slate-50">
                            <td class="td">{{ $label }}</td>
                            @foreach(array_keys($roles) as $role)
                                <td class="td text-center">
                                    @if(\App\Support\Permissions::can($role, $permission))
                                        <span class="inline-grid h-6 w-6 place-items-center rounded-full bg-emerald-50 text-emerald-600 ring-1 ring-inset ring-emerald-600/20" title="Allowed">
                                            @include('partials.icon', ['name' => 'check', 'class' => 'h-4 w-4'])
                                        </span>
                                    @else
                                        <span class="inline-grid h-6 w-6 place-items-center rounded-full bg-slate-50 text-slate-300 ring-1 ring-inset ring-slate-200" title="Not allowed">
                                            @include('partials.icon', ['name' => 'x', 'class' => 'h-3.5 w-3.5'])
                                        </span>
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="border-t border-slate-200 bg-slate-50 px-5 py-3.5 text-[13px] text-slate-500">
        A manager can never create or promote an owner, edit an owner's account, pay payroll,
        change subscription/settings, or download the full backup. Kitchen staff only see the kitchen display and KOT tickets.
    </div>
</div>
@endsection
