@extends('layouts.app')
@section('title', 'Super Admin')
@section('content')
<div class="min-h-screen bg-slate-100">
    <header class="text-white" style="background: linear-gradient(120deg,#0f172a,#312e81 60%,#155e75)">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 py-5 flex items-center gap-3">
            <img src="{{ asset('images/logo.webp') }}" class="h-11 w-11 rounded-xl object-cover" alt="">
            <div>
                <h1 class="font-extrabold text-lg leading-tight">JM Company Super Admin</h1>
                <p class="text-xs text-cyan-300">Module 7 · All tenants</p>
            </div>
            <form method="POST" action="{{ route('logout') }}" class="ml-auto">
                @csrf
                <button class="glass rounded-xl px-4 py-2 text-sm font-semibold hover:bg-white/15">Logout</button>
            </form>
        </div>
    </header>

    <main class="max-w-7xl mx-auto px-4 sm:px-6 py-8">
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            @foreach([
                ['Total Businesses', $totalTenants],
                ['Active', $activeTenants],
                ['Total Users', $totalUsers],
                ['Monthly Revenue', '₹' . number_format($monthlyRevenue)],
            ] as [$label, $value])
                <div class="card p-5">
                    <p class="text-xs font-bold uppercase tracking-wide text-slate-400">{{ $label }}</p>
                    <p class="text-3xl font-extrabold mt-1.5">{{ $value }}</p>
                </div>
            @endforeach
        </div>

        <div class="card p-5 sm:p-6 mt-6">
            <h2 class="font-extrabold text-lg">All tenants</h2>
            <div class="mt-4 overflow-x-auto">
                <table class="w-full text-sm min-w-[720px]">
                    <thead>
                        <tr class="text-left text-xs uppercase tracking-wide text-slate-400 border-b border-slate-100">
                            <th class="py-3 pr-4">Business</th><th class="py-3 pr-4">Type</th>
                            <th class="py-3 pr-4">Plan</th><th class="py-3 pr-4">Users</th>
                            <th class="py-3 pr-4">Status</th><th class="py-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($tenants as $tenant)
                            <tr class="border-b border-slate-50 hover:bg-slate-50">
                                <td class="py-3.5 pr-4">
                                    <span class="font-semibold">{{ $tenant->name }}</span>
                                    <span class="block text-xs font-mono text-indigo-600">/{{ $tenant->slug }}</span>
                                </td>
                                <td class="py-3.5 pr-4 capitalize text-slate-500">{{ $tenant->business_type }}</td>
                                <td class="py-3.5 pr-4">{{ $tenant->plan?->name ?? 'Free' }}</td>
                                <td class="py-3.5 pr-4">{{ $tenant->users_count }}</td>
                                <td class="py-3.5 pr-4">
                                    <span class="text-xs font-bold uppercase rounded-full px-2.5 py-1
                                        {{ $tenant->status === 'active' ? 'bg-emerald-50 text-emerald-600' : 'bg-red-50 text-red-600' }}">
                                        {{ $tenant->status }}
                                    </span>
                                </td>
                                <td class="py-3.5 text-right whitespace-nowrap">
                                    <a href="{{ route('tenant.dashboard', $tenant) }}"
                                       class="font-semibold text-indigo-600 hover:text-indigo-800 mr-3">Open</a>
                                    <form method="POST" class="inline"
                                          data-confirm="{{ $tenant->isSuspended() ? 'Activate' : 'Suspend' }} {{ $tenant->name }}?"
                                          action="{{ route('admin.tenants.toggle', $tenant) }}">
                                        @csrf
                                        <button class="font-semibold {{ $tenant->isSuspended() ? 'text-emerald-600' : 'text-red-600' }}">
                                            {{ $tenant->isSuspended() ? 'Activate' : 'Suspend' }}
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>
@endsection
