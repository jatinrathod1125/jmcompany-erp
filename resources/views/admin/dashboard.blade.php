@extends('layouts.app')
@section('title', 'Super Admin')
@section('content')
@php
    $planBadge = [
        'free' => 'bg-slate-100 text-slate-600',
        'growth' => 'bg-indigo-50 text-indigo-600',
        'pro' => 'bg-amber-50 text-amber-600',
    ];
    $typeBadge = [
        'bakery' => 'bg-pink-50 text-pink-600', 'cafe' => 'bg-amber-50 text-amber-700',
        'restaurant' => 'bg-orange-50 text-orange-600', 'salon' => 'bg-fuchsia-50 text-fuchsia-600',
        'kirana' => 'bg-green-50 text-green-600', 'pharmacy' => 'bg-emerald-50 text-emerald-600',
    ];
@endphp
<div class="min-h-screen bg-slate-100">
    {{-- gradient header --}}
    <header class="text-white sticky top-0 z-30 shadow-lg shadow-indigo-950/20"
            style="background: linear-gradient(120deg,#0f172a,#312e81 55%,#155e75)">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 py-4 flex flex-wrap items-center gap-3">
            <img src="{{ asset('images/logo.webp') }}" class="h-11 w-11 rounded-xl object-cover ring-2 ring-white/25" alt="JM Company">
            <div class="min-w-0">
                <h1 class="font-extrabold text-lg leading-tight truncate">JM Company Super Admin</h1>
                <p class="text-xs text-cyan-300">Module 7 · Platform control center</p>
            </div>
            <nav class="hidden md:flex items-center gap-1 ml-6 text-sm font-semibold text-slate-200">
                <a href="#overview" class="rounded-lg px-3 py-1.5 hover:bg-white/10">Overview</a>
                <a href="#tenants" class="rounded-lg px-3 py-1.5 hover:bg-white/10">Tenants</a>
                <a href="#plans" class="rounded-lg px-3 py-1.5 hover:bg-white/10">Plans</a>
                <a href="#activity" class="rounded-lg px-3 py-1.5 hover:bg-white/10">Activity</a>
            </nav>
            <div class="ml-auto flex items-center gap-2 sm:gap-3">
                <a href="{{ route('landing') }}" target="_blank"
                   class="hidden sm:inline-flex glass rounded-xl px-4 py-2 text-sm font-semibold hover:bg-white/15">View Site</a>
                <span class="hidden lg:flex items-center gap-2 text-sm">
                    <span class="h-8 w-8 rounded-full brand-gradient grid place-items-center font-extrabold text-xs ring-2 ring-white/25">
                        {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                    </span>
                    <span class="font-semibold">{{ auth()->user()->name }}</span>
                </span>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="glass rounded-xl px-4 py-2 text-sm font-semibold hover:bg-white/15">Logout</button>
                </form>
            </div>
        </div>
    </header>

    <main class="max-w-7xl mx-auto px-4 sm:px-6 py-6 sm:py-8" id="overview">
        {{-- hero banner + quick actions --}}
        <div class="rounded-3xl text-white p-6 sm:p-8 shadow-xl shadow-indigo-200"
             style="background: radial-gradient(600px 260px at 90% 0%, rgba(6,182,212,.55), transparent 60%), linear-gradient(120deg,#312e81,#1d4ed8 60%,#0e7490)">
            <p class="text-cyan-200 text-sm font-semibold">Namaste, {{ auth()->user()->name }}</p>
            <h2 class="text-2xl sm:text-3xl font-extrabold mt-1">
                {{ $totalTenants }} businesses are running on JM Company
            </h2>
            <p class="text-slate-200 mt-2 max-w-2xl text-sm sm:text-base">
                {{ $activeTenants }} active · {{ $suspendedTenants }} suspended ·
                {{ $newThisWeek }} new signup{{ $newThisWeek === 1 ? '' : 's' }} this week ·
                ₹{{ number_format($monthlyRevenue) }} monthly recurring revenue.
            </p>
            <div class="mt-5 flex flex-wrap gap-3">
                <a href="#tenants" class="bg-white text-indigo-700 font-bold rounded-xl px-5 py-2.5 hover:bg-indigo-50">Manage Tenants</a>
                <a href="{{ route('register') }}" target="_blank" class="glass rounded-xl px-5 py-2.5 font-semibold hover:bg-white/15">+ New Business Signup</a>
                <a href="#plans" class="glass rounded-xl px-5 py-2.5 font-semibold hover:bg-white/15">View Plans</a>
            </div>
        </div>

        {{-- stat cards --}}
        <div class="grid grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-4 mt-6">
            @foreach([
                ['Total Businesses', $totalTenants, 'all tenants', 'text-indigo-600 bg-indigo-50'],
                ['Active', $activeTenants, 'running now', 'text-emerald-600 bg-emerald-50'],
                ['Suspended', $suspendedTenants, 'blocked access', 'text-red-600 bg-red-50'],
                ['Total Users', $totalUsers, 'owners + staff', 'text-cyan-600 bg-cyan-50'],
                ['MRR', '₹' . number_format($monthlyRevenue), 'per month', 'text-amber-600 bg-amber-50'],
                ['New This Week', $newThisWeek, 'signups (7 days)', 'text-fuchsia-600 bg-fuchsia-50'],
            ] as [$label, $value, $hint, $chip])
                <div class="card p-5">
                    <span class="inline-block text-[11px] font-bold uppercase tracking-wide rounded-full px-2.5 py-1 {{ $chip }}">{{ $label }}</span>
                    <p class="text-3xl font-extrabold mt-2.5">{{ $value }}</p>
                    <p class="text-xs text-slate-500 mt-1">{{ $hint }}</p>
                </div>
            @endforeach
        </div>

        {{-- charts --}}
        <div class="grid xl:grid-cols-3 gap-5 mt-5">
            <div class="card p-5 sm:p-6 xl:col-span-2">
                <div class="flex items-center justify-between gap-3">
                    <h3 class="font-extrabold text-lg">Tenant growth</h3>
                    <span class="text-xs font-bold bg-emerald-50 text-emerald-600 rounded-full px-3 py-1">LAST 14 DAYS</span>
                </div>
                <div class="mt-4 h-64"><canvas id="growthChart"></canvas></div>
            </div>
            <div class="card p-5 sm:p-6">
                <h3 class="font-extrabold text-lg">Plan distribution</h3>
                <div class="mt-4 h-52 grid place-items-center"><canvas id="planChart"></canvas></div>
                <ul class="mt-4 space-y-2 text-sm">
                    @foreach($plans as $plan)
                        <li class="flex items-center gap-2">
                            <span class="h-2.5 w-2.5 rounded-full shrink-0"
                                  style="background: {{ ['#94a3b8', '#4f46e5', '#f59e0b'][$loop->index] ?? '#06b6d4' }}"></span>
                            <span class="font-semibold">{{ $plan->name }}</span>
                            <span class="ml-auto text-slate-500">{{ $plan->tenants_count }} tenant{{ $plan->tenants_count === 1 ? '' : 's' }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>

        {{-- tenants table --}}
        <div class="card p-5 sm:p-6 mt-5" id="tenants">
            <div class="flex flex-wrap items-center gap-3">
                <h3 class="font-extrabold text-lg">All tenants</h3>
                <span class="text-xs font-bold bg-indigo-50 text-indigo-600 rounded-full px-3 py-1">{{ $totalTenants }} BUSINESSES</span>
                <div class="ml-auto flex flex-wrap gap-2 w-full sm:w-auto">
                    <input id="tenant-search" type="text" placeholder="Search name, slug, owner, city..."
                           class="input !w-full sm:!w-64 !py-2 text-sm">
                    <select id="tenant-status" class="input !w-auto !py-2 text-sm font-semibold">
                        <option value="">All status</option>
                        <option value="active">Active</option>
                        <option value="suspended">Suspended</option>
                    </select>
                    <select id="tenant-plan" class="input !w-auto !py-2 text-sm font-semibold">
                        <option value="">All plans</option>
                        @foreach($plans as $plan)
                            <option value="{{ $plan->slug }}">{{ $plan->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="mt-4 overflow-x-auto">
                <table class="w-full text-sm min-w-[860px]">
                    <thead>
                        <tr class="text-left text-xs uppercase tracking-wide text-slate-400 border-b border-slate-100">
                            <th class="py-3 pr-4">Business</th><th class="py-3 pr-4">Type</th>
                            <th class="py-3 pr-4">Plan</th><th class="py-3 pr-4">Users</th>
                            <th class="py-3 pr-4">Joined</th><th class="py-3 pr-4">Status</th>
                            <th class="py-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody id="tenant-rows">
                        @foreach($tenants as $tenant)
                            <tr class="tenant-row border-b border-slate-50 hover:bg-slate-50"
                                data-status="{{ $tenant->status }}"
                                data-plan="{{ $tenant->plan?->slug ?? 'free' }}"
                                data-search="{{ strtolower($tenant->name . ' ' . $tenant->slug . ' ' . $tenant->business_type . ' ' . $tenant->city . ' ' . ($tenant->owner?->name ?? '') . ' ' . ($tenant->owner?->email ?? '')) }}">
                                <td class="py-3.5 pr-4">
                                    <div class="flex items-center gap-3 min-w-0">
                                        @if($tenant->logo)
                                            <img src="{{ asset('storage/' . $tenant->logo) }}" alt=""
                                                 class="h-10 w-10 rounded-xl object-cover shrink-0">
                                        @else
                                            <span class="h-10 w-10 rounded-xl text-white grid place-items-center font-extrabold shrink-0"
                                                  style="background: linear-gradient(135deg, {{ $tenant->theme_color ?? '#4f46e5' }}, #06b6d4)">
                                                {{ strtoupper(substr($tenant->name, 0, 1)) }}
                                            </span>
                                        @endif
                                        <span class="min-w-0">
                                            <span class="block font-semibold truncate">{{ $tenant->name }}</span>
                                            <span class="block text-xs font-mono text-indigo-600 truncate">/{{ $tenant->slug }}</span>
                                            <span class="block text-xs text-slate-400 truncate">
                                                {{ $tenant->owner?->name ?? 'No owner' }}{{ $tenant->city ? ' · ' . $tenant->city : '' }}
                                            </span>
                                        </span>
                                    </div>
                                </td>
                                <td class="py-3.5 pr-4">
                                    <span class="text-xs font-bold capitalize rounded-full px-2.5 py-1 {{ $typeBadge[$tenant->business_type] ?? 'bg-slate-100 text-slate-600' }}">
                                        {{ $tenant->business_type }}
                                    </span>
                                </td>
                                <td class="py-3.5 pr-4">
                                    <span class="text-xs font-bold rounded-full px-2.5 py-1 {{ $planBadge[$tenant->plan?->slug ?? 'free'] }}">
                                        {{ $tenant->plan?->name ?? 'Free' }}
                                    </span>
                                    <span class="block text-xs text-slate-400 mt-1">₹{{ number_format($tenant->plan?->price ?? 0) }}/mo</span>
                                </td>
                                <td class="py-3.5 pr-4 font-semibold">{{ $tenant->users_count }}</td>
                                <td class="py-3.5 pr-4 whitespace-nowrap">
                                    <span class="font-medium">{{ $tenant->created_at->format('d M Y') }}</span>
                                    <span class="block text-xs text-slate-400">{{ $tenant->created_at->diffForHumans() }}</span>
                                </td>
                                <td class="py-3.5 pr-4">
                                    <span class="inline-flex items-center gap-1.5 text-xs font-bold uppercase rounded-full px-2.5 py-1
                                        {{ $tenant->status === 'active' ? 'bg-emerald-50 text-emerald-600' : 'bg-red-50 text-red-600' }}">
                                        <span class="h-1.5 w-1.5 rounded-full {{ $tenant->status === 'active' ? 'bg-emerald-500' : 'bg-red-500' }}"></span>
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
                        <tr id="tenant-empty" class="hidden">
                            <td colspan="7" class="py-10 text-center text-slate-400 font-medium">
                                No tenant matches your search.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        {{-- plans --}}
        <div class="mt-5" id="plans">
            <h3 class="font-extrabold text-lg">Subscription plans</h3>
            <div class="grid md:grid-cols-3 gap-4 mt-4">
                @foreach($plans as $plan)
                    <div class="card p-6 relative overflow-hidden {{ $plan->slug === 'growth' ? 'ring-2 ring-indigo-500' : '' }}">
                        @if($plan->slug === 'growth')
                            <span class="absolute top-4 right-4 text-[11px] font-bold brand-gradient text-white rounded-full px-2.5 py-1">POPULAR</span>
                        @endif
                        <p class="font-extrabold text-lg">{{ $plan->name }}</p>
                        <p class="mt-1"><span class="text-3xl font-extrabold">₹{{ number_format($plan->price) }}</span>
                            <span class="text-slate-400 text-sm font-medium">/month</span></p>
                        <div class="flex gap-4 mt-4 text-sm">
                            <span><strong>{{ $plan->tenants_count }}</strong> <span class="text-slate-500">tenants</span></span>
                            <span><strong>₹{{ number_format($plan->price * $tenants->where('plan_id', $plan->id)->where('status', 'active')->count()) }}</strong>
                                <span class="text-slate-500">MRR</span></span>
                        </div>
                        <ul class="mt-4 space-y-1.5 text-sm text-slate-500">
                            @foreach($plan->features ?? [] as $feature)
                                <li class="flex gap-2"><span class="text-emerald-500 font-bold">✓</span>{{ $feature }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- recent signups + activity --}}
        <div class="grid xl:grid-cols-2 gap-5 mt-5" id="activity">
            <div class="card p-5 sm:p-6">
                <h3 class="font-extrabold text-lg">Recent signups</h3>
                <ul class="mt-4 space-y-4">
                    @forelse($recentSignups as $tenant)
                        <li class="flex items-center gap-3">
                            <span class="h-10 w-10 rounded-xl text-white grid place-items-center font-extrabold shrink-0"
                                  style="background: linear-gradient(135deg, {{ $tenant->theme_color ?? '#4f46e5' }}, #06b6d4)">
                                {{ strtoupper(substr($tenant->name, 0, 1)) }}
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-sm font-semibold truncate">{{ $tenant->name }}</span>
                                <span class="block text-xs text-slate-400 truncate capitalize">
                                    {{ $tenant->business_type }}{{ $tenant->city ? ' · ' . $tenant->city : '' }} · {{ $tenant->plan?->name ?? 'Free' }} plan
                                </span>
                            </span>
                            <span class="text-xs text-slate-400 whitespace-nowrap">{{ $tenant->created_at->diffForHumans() }}</span>
                        </li>
                    @empty
                        <li class="text-sm text-slate-500">No signups yet.</li>
                    @endforelse
                </ul>
            </div>

            <div class="card p-5 sm:p-6">
                <h3 class="font-extrabold text-lg">Recent activity</h3>
                <ul class="mt-4 space-y-4">
                    @forelse($recentActivities as $activity)
                        <li class="flex gap-3">
                            <span class="mt-1 h-2.5 w-2.5 rounded-full brand-gradient shrink-0"></span>
                            <span class="min-w-0">
                                <span class="block text-sm font-semibold">{{ $activity->description ?? $activity->action }}</span>
                                <span class="block text-xs text-slate-400">
                                    {{ $activity->tenant?->name ?? 'Platform' }} ·
                                    {{ $activity->user?->name ?? 'System' }} ·
                                    {{ $activity->created_at->diffForHumans() }}
                                </span>
                            </span>
                        </li>
                    @empty
                        <li class="text-sm text-slate-500">No activity yet.</li>
                    @endforelse
                </ul>
            </div>
        </div>

        <p class="text-center text-xs text-slate-400 mt-8">
            JM Company Super Admin · Module 7 of 65 · {{ $totalTenants }} tenants · ₹{{ number_format($monthlyRevenue) }} MRR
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
    gradient.addColorStop(0, 'rgba(79,70,229,.35)');
    gradient.addColorStop(1, 'rgba(6,182,212,.02)');
    new Chart(growthCtx, {
        type: 'line',
        data: {
            labels: @json($growthLabels),
            datasets: [{
                label: 'Total tenants', data: @json($growthData),
                borderColor: '#4f46e5', backgroundColor: gradient, fill: true,
                tension: .4, pointBackgroundColor: '#06b6d4', pointBorderColor: '#fff', pointRadius: 3.5,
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
                backgroundColor: ['#94a3b8', '#4f46e5', '#f59e0b'],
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
