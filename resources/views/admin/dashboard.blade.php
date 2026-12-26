@extends('layouts.app')
@section('title', 'Super Admin')
@section('content')
@php
    $planBadge = [
        'free' => 'badge-slate',
        'growth' => 'badge-indigo',
        'pro' => 'badge-amber',
    ];
@endphp
<div class="min-h-screen bg-slate-50">
    {{-- header --}}
    <header class="sticky top-0 z-30 border-b border-slate-200 bg-white/90 backdrop-blur">
        <div class="mx-auto flex max-w-7xl flex-wrap items-center gap-x-3 gap-y-2 px-4 py-3 sm:px-6">
            <a href="{{ route('landing') }}" class="flex min-w-0 items-center gap-2.5">
                <img loading="lazy" decoding="async" src="{{ asset('images/logo.webp') }}" class="h-9 w-9 rounded-lg object-cover" alt="JM Company">
                <span class="min-w-0">
                    <span class="block truncate text-[15px] font-bold leading-tight tracking-tight text-slate-900">JM Company Super Admin</span>
                    <span class="block text-[12px] leading-tight text-slate-500">Platform control center</span>
                </span>
            </a>

            <nav class="ml-4 hidden items-center gap-1 text-sm font-medium text-slate-600 md:flex">
                @foreach([['#overview', 'Overview'], ['#tenants', 'Tenants'], ['#plans', 'Plans'], ['#activity', 'Activity']] as [$href, $label])
                    <a href="{{ $href }}" class="rounded-md px-3 py-1.5 transition hover:bg-slate-100 hover:text-slate-900">{{ $label }}</a>
                @endforeach
            </nav>

            <div class="ml-auto flex items-center gap-2 sm:gap-3">
                <a href="{{ route('landing') }}" target="_blank" class="btn-secondary hidden !py-1.5 sm:inline-flex">
                    @include('partials.icon', ['name' => 'store', 'class' => 'h-4 w-4 text-slate-400'])
                    View Site
                </a>
                <span class="hidden items-center gap-2 lg:flex">
                    <span class="grid h-8 w-8 place-items-center rounded-full bg-indigo-600 text-[12px] font-bold text-white">
                        {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                    </span>
                    <span class="text-sm font-semibold text-slate-800">{{ auth()->user()->name }}</span>
                </span>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="btn-secondary !py-1.5">Logout</button>
                </form>
            </div>
        </div>
    </header>

    <main class="mx-auto max-w-7xl px-4 py-6 sm:px-6 sm:py-8" id="overview">
        {{-- page header + quick actions --}}
        <div class="card flex flex-wrap items-center gap-4 p-5 sm:p-6">
            <div class="min-w-0 flex-1">
                <p class="text-[13px] font-medium text-slate-500">Namaste, {{ auth()->user()->name }}</p>
                <h2 class="page-title mt-0.5">{{ $totalTenants }} businesses are running on JM Company</h2>
                <p class="mt-1.5 text-sm text-slate-500">
                    {{ $activeTenants }} active · {{ $suspendedTenants }} suspended ·
                    {{ $newThisWeek }} new signup{{ $newThisWeek === 1 ? '' : 's' }} this week ·
                    ₹{{ number_format($monthlyRevenue) }} monthly recurring revenue.
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="#tenants" class="btn-primary">Manage Tenants</a>
                <a href="{{ route('register') }}" target="_blank" class="btn-secondary">
                    @include('partials.icon', ['name' => 'plus', 'class' => 'h-4 w-4'])
                    New Business Signup
                </a>
                <a href="#plans" class="btn-secondary">View Plans</a>
            </div>
        </div>

        {{-- stat cards --}}
        <div class="mt-5 grid grid-cols-2 gap-4 lg:grid-cols-3 xl:grid-cols-6">
            @foreach([
                ['store', 'Total Businesses', $totalTenants, 'all tenants', 'bg-indigo-50 text-indigo-600'],
                ['check', 'Active', $activeTenants, 'running now', 'bg-emerald-50 text-emerald-600'],
                ['clock', 'Suspended', $suspendedTenants, 'blocked access', 'bg-rose-50 text-rose-600'],
                ['users', 'Total Users', $totalUsers, 'owners + staff', 'bg-slate-100 text-slate-600'],
                ['wallet', 'MRR', '₹' . number_format($monthlyRevenue), 'per month', 'bg-indigo-50 text-indigo-600'],
                ['sparkles', 'New This Week', $newThisWeek, 'signups (7 days)', 'bg-slate-100 text-slate-600'],
            ] as [$icon, $label, $value, $hint, $chip])
                <div class="card p-4 sm:p-5">
                    <div class="flex items-center justify-between gap-2">
                        <p class="kpi-label">{{ $label }}</p>
                        <span class="grid h-8 w-8 shrink-0 place-items-center rounded-lg {{ $chip }}">
                            @include('partials.icon', ['name' => $icon, 'class' => 'h-[18px] w-[18px]'])
                        </span>
                    </div>
                    <p class="kpi-value">{{ $value }}</p>
                    <p class="mt-0.5 text-[12px] text-slate-400">{{ $hint }}</p>
                </div>
            @endforeach
        </div>

        {{-- charts --}}
        <div class="mt-5 grid gap-5 xl:grid-cols-3">
            <div class="card p-5 sm:p-6 xl:col-span-2">
                <div class="flex items-center justify-between gap-3">
                    <h3 class="section-title">Tenant growth</h3>
                    <span class="badge-slate badge">Last 14 days</span>
                </div>
                <div class="mt-4 h-64"><canvas id="growthChart"></canvas></div>
            </div>
            <div class="card p-5 sm:p-6">
                <h3 class="section-title">Plan distribution</h3>
                <div class="mt-4 grid h-52 place-items-center"><canvas id="planChart"></canvas></div>
                <ul class="mt-4 space-y-2 text-sm">
                    @foreach($plans as $plan)
                        <li class="flex items-center gap-2">
                            <span class="h-2.5 w-2.5 shrink-0 rounded-full"
                                  style="background: {{ ['#94a3b8', '#4f46e5', '#a5b4fc'][$loop->index] ?? '#cbd5e1' }}"></span>
                            <span class="font-medium text-slate-800">{{ $plan->name }}</span>
                            <span class="ml-auto text-slate-500">{{ $plan->tenants_count }} tenant{{ $plan->tenants_count === 1 ? '' : 's' }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>

        {{-- tenants table --}}
        <div class="card mt-5 scroll-mt-24 p-5 sm:p-6" id="tenants">
            <div class="flex flex-wrap items-center gap-3">
                <h3 class="section-title">All tenants</h3>
                <span class="badge-indigo badge">{{ $totalTenants }} businesses</span>
                <div class="ml-auto flex w-full flex-wrap gap-2 sm:w-auto">
                    <span class="relative w-full sm:w-64">
                        <span class="pointer-events-none absolute inset-y-0 left-2.5 flex items-center text-slate-400">
                            @include('partials.icon', ['name' => 'search', 'class' => 'h-4 w-4'])
                        </span>
                        <input id="tenant-search" type="text" placeholder="Search name, slug, owner, city..."
                               class="input !py-2 !pl-8 text-sm">
                    </span>
                    <select id="tenant-status" class="input !w-auto !py-2 text-sm font-medium">
                        <option value="">All status</option>
                        <option value="active">Active</option>
                        <option value="suspended">Suspended</option>
                    </select>
                    <select id="tenant-plan" class="input !w-auto !py-2 text-sm font-medium">
                        <option value="">All plans</option>
                        @foreach($plans as $plan)
                            <option value="{{ $plan->slug }}">{{ $plan->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="mt-4 overflow-x-auto">
                <table class="w-full min-w-[860px] text-sm">
                    <thead>
                        <tr>
                            <th class="th">Business</th><th class="th">Type</th>
                            <th class="th">Plan</th><th class="th">Users</th>
                            <th class="th">Joined</th><th class="th">Status</th>
                            <th class="th text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody id="tenant-rows">
                        @foreach($tenants as $tenant)
                            <tr class="tenant-row transition hover:bg-slate-50"
                                data-status="{{ $tenant->status }}"
                                data-plan="{{ $tenant->plan?->slug ?? 'free' }}"
                                data-search="{{ strtolower($tenant->name . ' ' . $tenant->slug . ' ' . $tenant->business_type . ' ' . $tenant->city . ' ' . ($tenant->owner?->name ?? '') . ' ' . ($tenant->owner?->email ?? '')) }}">
                                <td class="td">
                                    <div class="flex min-w-0 items-center gap-3">
                                        @if($tenant->logo)
                                            <img loading="lazy" decoding="async" src="{{ $tenant->logo_url }}" alt=""
                                                 class="h-10 w-10 shrink-0 rounded-lg object-cover ring-1 ring-slate-200">
                                        @else
                                            <span class="grid h-10 w-10 shrink-0 place-items-center rounded-lg text-sm font-bold text-white"
                                                  style="background-color: {{ $tenant->theme_color ?? '#4f46e5' }}">
                                                {{ strtoupper(substr($tenant->name, 0, 1)) }}
                                            </span>
                                        @endif
                                        <span class="min-w-0">
                                            <span class="block truncate font-semibold text-slate-900">{{ $tenant->name }}</span>
                                            <span class="block truncate font-mono text-[12px] text-indigo-600">/{{ $tenant->slug }}</span>
                                            <span class="block truncate text-[12px] text-slate-400">
                                                {{ $tenant->owner?->name ?? 'No owner' }}{{ $tenant->city ? ' · ' . $tenant->city : '' }}
                                            </span>
                                        </span>
                                    </div>
                                </td>
                                <td class="td">
                                    <span class="badge-slate badge capitalize">{{ $tenant->business_type }}</span>
                                </td>
                                <td class="td">
                                    <span class="{{ $planBadge[$tenant->plan?->slug ?? 'free'] ?? 'badge-slate' }} badge">
                                        {{ $tenant->plan?->name ?? 'Free' }}
                                    </span>
                                    <span class="mt-1 block text-[12px] text-slate-400">₹{{ number_format($tenant->plan?->price ?? 0) }}/mo</span>
                                </td>
                                <td class="td font-semibold text-slate-900">{{ $tenant->users_count }}</td>
                                <td class="td whitespace-nowrap">
                                    <span class="font-medium text-slate-800">{{ $tenant->created_at->format('d M Y') }}</span>
                                    <span class="block text-[12px] text-slate-400">{{ $tenant->created_at->diffForHumans() }}</span>
                                </td>
                                <td class="td">
                                    <span class="{{ $tenant->status === 'active' ? 'badge-green' : 'badge-red' }} badge capitalize">
                                        <span class="h-1.5 w-1.5 rounded-full {{ $tenant->status === 'active' ? 'bg-emerald-500' : 'bg-rose-500' }}"></span>
                                        {{ $tenant->status }}
                                    </span>
                                </td>
                                <td class="td whitespace-nowrap text-right">
                                    <a href="{{ route('tenant.dashboard', $tenant) }}"
                                       class="mr-3 font-semibold text-indigo-600 hover:text-indigo-800">Open</a>
                                    <form method="POST" class="inline"
                                          data-confirm="{{ $tenant->isSuspended() ? 'Activate' : 'Suspend' }} {{ $tenant->name }}?"
                                          action="{{ route('admin.tenants.toggle', $tenant) }}">
                                        @csrf
                                        <button class="font-semibold {{ $tenant->isSuspended() ? 'text-emerald-600 hover:text-emerald-800' : 'text-rose-600 hover:text-rose-800' }}">
                                            {{ $tenant->isSuspended() ? 'Activate' : 'Suspend' }}
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                        <tr id="tenant-empty" class="hidden">
                            <td colspan="7" class="td py-10 text-center font-medium text-slate-400">
                                No tenant matches your search.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        {{-- plans --}}
        <div class="mt-6 scroll-mt-24" id="plans">
            <h3 class="section-title">Subscription plans</h3>
            <div class="mt-4 grid gap-4 md:grid-cols-3">
                @foreach($plans as $plan)
                    <div class="card relative p-6 {{ $plan->slug === 'growth' ? 'ring-2 ring-indigo-600' : '' }}">
                        @if($plan->slug === 'growth')
                            <span class="badge absolute right-4 top-4 bg-indigo-600 uppercase tracking-wide text-white ring-indigo-600">Popular</span>
                        @endif
                        <p class="text-[16px] font-bold text-slate-900">{{ $plan->name }}</p>
                        <p class="mt-1.5 flex items-baseline gap-1.5">
                            <span class="text-3xl font-bold tracking-tight text-slate-900">₹{{ number_format($plan->price) }}</span>
                            <span class="text-sm font-medium text-slate-400">/month</span>
                        </p>
                        <div class="mt-4 flex gap-5 border-t border-slate-100 pt-4 text-sm">
                            <span><strong class="text-slate-900">{{ $plan->tenants_count }}</strong> <span class="text-slate-500">tenants</span></span>
                            <span><strong class="text-slate-900">₹{{ number_format($plan->price * $tenants->where('plan_id', $plan->id)->where('status', 'active')->count()) }}</strong>
                                <span class="text-slate-500">MRR</span></span>
                        </div>
                        <ul class="mt-4 space-y-2 text-sm text-slate-500">
                            @foreach($plan->features ?? [] as $feature)
                                <li class="flex items-start gap-2">
                                    @include('partials.icon', ['name' => 'check', 'class' => 'mt-0.5 h-[18px] w-[18px] shrink-0 text-emerald-600'])
                                    {{ $feature }}
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- recent signups + activity --}}
        <div class="mt-5 grid scroll-mt-24 gap-5 xl:grid-cols-2" id="activity">
            <div class="card p-5 sm:p-6">
                <h3 class="section-title">Recent signups</h3>
                <ul class="mt-2 divide-y divide-slate-50">
                    @forelse($recentSignups as $tenant)
                        <li class="flex items-center gap-3 py-3">
                            <span class="grid h-10 w-10 shrink-0 place-items-center rounded-lg text-sm font-bold text-white"
                                  style="background-color: {{ $tenant->theme_color ?? '#4f46e5' }}">
                                {{ strtoupper(substr($tenant->name, 0, 1)) }}
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="block truncate text-sm font-semibold text-slate-900">{{ $tenant->name }}</span>
                                <span class="block truncate text-[12px] capitalize text-slate-400">
                                    {{ $tenant->business_type }}{{ $tenant->city ? ' · ' . $tenant->city : '' }} · {{ $tenant->plan?->name ?? 'Free' }} plan
                                </span>
                            </span>
                            <span class="whitespace-nowrap text-[12px] text-slate-400">{{ $tenant->created_at->diffForHumans() }}</span>
                        </li>
                    @empty
                        <li class="py-3 text-sm text-slate-500">No signups yet.</li>
                    @endforelse
                </ul>
            </div>

            <div class="card p-5 sm:p-6">
                <h3 class="section-title">Recent activity</h3>
                <ul class="mt-2 divide-y divide-slate-50">
                    @forelse($recentActivities as $activity)
                        <li class="flex gap-3 py-3">
                            <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full bg-indigo-500"></span>
                            <span class="min-w-0">
                                <span class="block text-sm font-medium text-slate-800">{{ $activity->description ?? $activity->action }}</span>
                                <span class="block text-[12px] text-slate-400">
                                    {{ $activity->tenant?->name ?? 'Platform' }} ·
                                    {{ $activity->user?->name ?? 'System' }} ·
                                    {{ $activity->created_at->diffForHumans() }}
                                </span>
                            </span>
                        </li>
                    @empty
                        <li class="py-3 text-sm text-slate-500">No activity yet.</li>
                    @endforelse
                </ul>
            </div>
        </div>

        <p class="mt-8 text-center text-[12px] text-slate-400">
            JM Company Super Admin · {{ $totalTenants }} tenants · ₹{{ number_format($monthlyRevenue) }} MRR
        </p>
    </main>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
    // tenant growth line chart
    const growthCtx = document.getElementById('growthChart');
    const gradient = growthCtx.getContext('2d').createLinearGradient(0, 0, 0, 260);
    gradient.addColorStop(0, 'rgba(79,70,229,.28)');
    gradient.addColorStop(1, 'rgba(79,70,229,.02)');
    new Chart(growthCtx, {
        type: 'line',
        data: {
            labels: @json($growthLabels),
            datasets: [{
                label: 'Total tenants', data: @json($growthData),
                borderColor: '#4f46e5', backgroundColor: gradient, fill: true,
                tension: .4, pointBackgroundColor: '#4f46e5', pointBorderColor: '#fff', pointRadius: 3.5,
            }],
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#f1f5f9' } },
                x: { grid: { display: false }, ticks: { maxTicksLimit: 7 } },
            },
        },
    });

    // plan distribution doughnut
    new Chart(document.getElementById('planChart'), {
        type: 'doughnut',
        data: {
            labels: @json($planLabels),
            datasets: [{
                data: @json($planData),
                backgroundColor: ['#94a3b8', '#4f46e5', '#a5b4fc'],
                borderColor: '#fff', borderWidth: 3,
            }],
        },
        options: {
            responsive: true, maintainAspectRatio: false, cutout: '68%',
            plugins: { legend: { display: false } },
        },
    });

    // live search + status/plan filter for the tenants table
    function filterTenants() {
        const q = $('#tenant-search').val().toLowerCase().trim();
        const status = $('#tenant-status').val();
        const plan = $('#tenant-plan').val();
        let visible = 0;
        $('.tenant-row').each(function () {
            const show = $(this).data('search').includes(q)
                && (!status || $(this).data('status') === status)
                && (!plan || $(this).data('plan') === plan);
            $(this).toggle(show);
            if (show) visible++;
        });
        $('#tenant-empty').toggleClass('hidden', visible > 0);
    }
    $('#tenant-search').on('keyup', filterTenants);
    $('#tenant-status, #tenant-plan').on('change', filterTenants);
</script>
@endpush
