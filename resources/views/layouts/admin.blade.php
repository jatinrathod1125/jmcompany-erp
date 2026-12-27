@extends('layouts.app')
@section('content')
<div class="flex min-h-screen" x-data="{ sidebar: false }">
    <aside class="fixed inset-y-0 left-0 z-40 w-[240px] -translate-x-full border-r border-slate-200 bg-white transition-transform lg:translate-x-0"
           :class="sidebar && 'translate-x-0'" x-cloak>
        <div class="flex h-full flex-col">
            <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5 px-4 pt-4">
                <img src="{{ asset('images/logo-mark.png') }}" alt="JM Company" class="h-8 w-8 rounded-lg object-contain bg-white p-0.5 ring-1 ring-slate-200">
                <span class="text-[15px] font-bold tracking-tight">JM Company</span>
                <span class="badge-amber ml-auto">Super Admin</span>
            </a>
            <nav class="flex-1 space-y-0.5 overflow-y-auto px-3 py-4">
                @foreach([
                    ['admin.dashboard', 'Overview', 'chart'],
                    ['admin.tenants', 'Tenants', 'store'],
                    ['admin.billing', 'Billing', 'wallet'],
                    ['admin.plans', 'Plans', 'tag'],
                    ['admin.announcements', 'Announcements', 'bell'],
                    ['admin.leads', 'Leads', 'users'],
                    ['admin.coupons', 'Coupons', 'gift'],
                    ['admin.audit', 'Audit Log', 'document'],
                    ['admin.system', 'System & Settings', 'cog'],
                ] as [$route, $label, $icon])
                    <a href="{{ route($route) }}" @click="sidebar = false"
                       class="nav-item {{ request()->routeIs($route) || ($route === 'admin.tenants' && request()->routeIs('admin.tenants.*')) ? 'nav-item-active' : '' }}">
                        @include('partials.icon', ['name' => $icon, 'class' => 'h-[18px] w-[18px] shrink-0 ' . (request()->routeIs($route) ? 'text-indigo-600' : 'text-slate-400')])
                        <span class="flex-1 truncate">{{ $label }}</span>
                    </a>
                @endforeach
            </nav>
            <div class="border-t border-slate-200 p-3">
                <p class="truncate px-1 text-[13px] font-semibold">{{ auth()->user()->name }}</p>
                <p class="truncate px-1 text-[11.5px] text-slate-500">{{ auth()->user()->email }}</p>
                <div class="mt-2 flex gap-2">
                    <a href="{{ route('landing') }}" target="_blank" class="btn-secondary flex-1 !py-1.5 text-[13px]">View Site</a>
                    <form method="POST" action="{{ route('logout') }}" class="flex-1">@csrf
                        <button class="btn-secondary w-full !py-1.5 text-[13px]">Logout</button>
                    </form>
                </div>
            </div>
        </div>
    </aside>
    <div x-show="sidebar" x-cloak @click="sidebar = false" class="fixed inset-0 z-30 bg-slate-900/50 lg:hidden"></div>
    <div class="min-w-0 flex-1 lg:ml-[240px]">
        <header class="sticky top-0 z-20 border-b border-slate-200 bg-white/90 backdrop-blur">
            <div class="mx-auto flex h-14 max-w-[1280px] items-center gap-3 px-4 sm:px-6">
                <button @click="sidebar = true" class="rounded-md p-1.5 text-slate-600 hover:bg-slate-100 lg:hidden" aria-label="Open menu">
                    @include('partials.icon', ['name' => 'menu', 'class' => 'h-5 w-5'])
                </button>
                <h1 class="truncate font-semibold text-slate-900">@yield('heading', 'Super Admin')</h1>
                @if(\App\Models\PlatformSetting::maintenanceMode())
                    <span class="badge-red badge">Maintenance ON</span>
                @endif
            </div>
        </header>
        <main class="mx-auto max-w-[1280px] p-4 sm:p-6">
            @yield('admin-content')
        </main>
    </div>
</div>
@endsection
