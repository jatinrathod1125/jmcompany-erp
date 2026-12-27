<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — {{ $tenant->name }} | JM Company</title>
    <link rel="icon" href="{{ $tenant->logo_url ?: asset('images/logo-mark.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @include('partials.tenant-theme')
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    @stack('head')
</head>
<body class="tenant-themed font-sans bg-slate-50 text-slate-900 antialiased" x-data="{ sidebar: false }" @open-sidebar.window="sidebar = true">
    @if(session('success'))
        <div id="flash-data" data-type="success" data-message="{{ session('success') }}"></div>
    @elseif(session('error'))
        <div id="flash-data" data-type="error" data-message="{{ session('error') }}"></div>
    @endif

    @php
        $user = auth()->user();
        $initials = collect(explode(' ', trim($user->name)))->filter()
            ->take(2)->map(fn ($w) => strtoupper(substr($w, 0, 1)))->implode('') ?: 'U';
        $tenantInitial = strtoupper(substr(trim($tenant->name), 0, 1)) ?: 'J';
        // business type / slug are stored lowercase; normalise anyway so
        // module filtering and display never depend on stored casing
        $tenantType = strtolower(trim((string) $tenant->business_type));
        $tenantSlug = strtolower(trim((string) $tenant->slug));
        $isFoodBusiness = in_array($tenantType, ['bakery', 'cafe', 'restaurant'], true);
        $catalogLabel = $tenantType === 'salon' ? 'products / services' : 'products';
        $unreadCount = $tenant->appNotifications()->whereNull('read_at')->count();

        // one icon per nav group; module rows fall back to their group icon
        $groupIcons = [
            'Platform' => 'home', 'Menu & Product' => 'cube', 'POS & Orders' => 'cart',
            'Invoice' => 'receipt', 'CRM' => 'users', 'Inventory' => 'grid',
            'Staff' => 'users', 'Reports' => 'chart', 'Extra' => 'sparkles',
            // business-type renames from Modules::groupsFor()
            'Services & Products' => 'cube', 'Products' => 'cube', 'Pharmacy' => 'medical',
            'POS & Appointments' => 'calendar', 'Salon' => 'calendar', 'POS & Sales' => 'cart',
        ];
        $routeIcons = [
            'landing' => 'store', 'login' => 'users', 'tenant.dashboard' => 'home',
            'tenant.setup' => 'sparkles', 'tenant.staff.index' => 'users',
            'tenant.subscription' => 'wallet', 'admin.dashboard' => 'chart',
            'tenant.settings' => 'cog', 'tenant.categories.index' => 'grid',
            'tenant.products.index' => 'cube', 'tenant.variants.index' => 'tag',
            'tenant.addons.index' => 'plus', 'tenant.combos.index' => 'gift',
            'tenant.recipes.index' => 'document', 'tenant.menu-import' => 'sparkles',
            'tenant.qr-menu' => 'qr', 'tenant.pos' => 'receipt',
            'tenant.tables.index' => 'grid', 'tenant.kots' => 'document',
            'tenant.kitchen' => 'fire', 'tenant.orders' => 'cart',
            'tenant.coupons.index' => 'tag', 'tenant.payments.index' => 'wallet',
            'tenant.day-close' => 'clock', 'tenant.invoices.index' => 'receipt',
            'tenant.invoice-designer' => 'document', 'tenant.credit-notes' => 'arrow',
            'tenant.dues' => 'wallet', 'tenant.customers.index' => 'users',
            'tenant.loyalty' => 'star', 'tenant.feedback' => 'star',
            'tenant.whatsapp' => 'phone', 'tenant.campaigns' => 'bell',
            'tenant.birthdays' => 'gift', 'tenant.customer-groups' => 'users',
            'tenant.stock.index' => 'cube', 'tenant.low-stock' => 'bell',
            'tenant.suppliers.index' => 'truck', 'tenant.purchases.index' => 'cart',
            'tenant.wastage' => 'fire', 'tenant.transfers' => 'arrow',
            'tenant.barcode' => 'qr', 'tenant.hr.staff' => 'users',
            'tenant.attendance' => 'calendar', 'tenant.shifts' => 'clock',
            'tenant.payroll' => 'wallet', 'tenant.advances' => 'wallet',
            'tenant.performance' => 'chart', 'tenant.reports.sales' => 'chart',
            'tenant.reports.products' => 'cube', 'tenant.reports.gst' => 'receipt',
            'tenant.reports.profit-loss' => 'chart', 'tenant.reports.staff' => 'users',
            'tenant.reports.export' => 'document', 'tenant.analytics' => 'chart',
            'tenant.notifications' => 'bell', 'tenant.activity-log' => 'clock',
            'tenant.backup' => 'document', 'tenant.storefront' => 'store',
            'tenant.prescriptions.index' => 'document', 'tenant.batches.index' => 'medical', 'tenant.appointments.index' => 'calendar',
        ];
        // detail / create screens highlight their parent module
        $routeAliases = [
            'tenant.products.create' => 'tenant.products.index',
            'tenant.products.edit' => 'tenant.products.index',
            'tenant.recipes.edit' => 'tenant.recipes.index',
            'tenant.invoices.create' => 'tenant.invoices.index',
            'tenant.invoices.print' => 'tenant.invoices.index',
            'tenant.invoices.thermal' => 'tenant.invoices.index',
            'tenant.purchases.create' => 'tenant.purchases.index',
            'tenant.purchases.show' => 'tenant.purchases.index',
            'tenant.customers.show' => 'tenant.customers.index',
            'tenant.staff.create' => 'tenant.staff.index',
            'tenant.staff.edit' => 'tenant.staff.index',
            'tenant.prescriptions.create' => 'tenant.prescriptions.index',
            'tenant.prescriptions.show' => 'tenant.prescriptions.index',
            'tenant.prescriptions.edit' => 'tenant.prescriptions.index',
            'tenant.batches.create' => 'tenant.batches.index',
            'tenant.batches.show' => 'tenant.batches.index',
            'tenant.batches.edit' => 'tenant.batches.index',
        ];
        $currentRoute = $routeAliases[request()->route()?->getName()] ?? request()->route()?->getName();
        // kitchen role lands on the kitchen display, but only food
        // businesses have one — salon / kirana / pharmacy go to dashboard
        $homeUrl = $isFoodBusiness && $user->hasRole('kitchen') && ! $user->is_super_admin
            ? route('tenant.kitchen', $tenant) : route('tenant.dashboard', $tenant);
        $seenRoutes = [];
        $plan = $tenant->plan;
        $productCount = $tenant->products()->count();
        $productUsage = $plan?->max_products ? min(100, round($productCount / $plan->max_products * 100)) : null;
    @endphp

    <div class="flex min-h-screen">
        {{-- ===== sidebar (260px, white) / mobile drawer ===== --}}
        <aside class="fixed inset-y-0 left-0 z-40 w-[260px] -translate-x-full border-r border-slate-200 bg-white transition-transform duration-200 lg:translate-x-0"
               :class="sidebar && 'translate-x-0'" x-cloak>
            <div class="flex h-full flex-col">
                {{-- logo --}}
                <a href="{{ $homeUrl }}" class="flex items-center gap-2.5 px-4 pt-4">
                    <img src="{{ asset('images/logo-mark.png') }}" alt="JM Company" class="h-8 w-8 rounded-lg object-contain bg-white p-0.5 ring-1 ring-slate-200">
                    <span class="text-[15px] font-bold tracking-tight">JM Company</span>
                    <span class="badge-indigo ml-auto">ERP</span>
                </a>

                {{-- tenant switcher block --}}
                <div class="px-3 pt-4">
                    <a href="{{ $homeUrl }}"
                       class="flex items-center gap-2.5 rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-2 transition hover:bg-slate-100">
                        @if($tenant->logo_url)
                            <img src="{{ $tenant->logo_url }}" alt="{{ $tenant->name }} logo"
                                 class="h-8 w-8 shrink-0 rounded-md object-cover ring-1 ring-slate-200">
                        @else
                            <span class="grid h-8 w-8 shrink-0 place-items-center rounded-md bg-indigo-600 text-[13px] font-bold text-white">{{ $tenantInitial }}</span>
                        @endif
                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-[13.5px] font-semibold leading-tight">{{ $tenant->name }}</span>
                            <span class="block truncate text-[11.5px] lowercase leading-tight text-slate-500">{{ $tenantType }} · /{{ $tenantSlug }}</span>
                        </span>
                        @include('partials.icon', ['name' => 'chevron', 'class' => 'h-4 w-4 shrink-0 text-slate-400'])
                    </a>
                </div>

                {{-- module search --}}
                <div class="px-3 pt-3">
                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 left-2.5 flex items-center text-slate-400">
                            @include('partials.icon', ['name' => 'search', 'class' => 'h-4 w-4'])
                        </span>
                        <input id="module-search" type="text" placeholder="Search modules"
                               class="input !py-1.5 !pl-8 !pr-9 text-[13px]">
                        <kbd class="pointer-events-none absolute inset-y-0 right-2.5 flex items-center text-[10px] font-semibold text-slate-400">/</kbd>
                    </div>
                </div>

                {{-- nav groups --}}
                <nav class="sidebar-scroll flex-1 space-y-4 overflow-y-auto px-3 pb-4 pt-4">
                    @foreach(\App\Support\Modules::groupsFor($tenantType) as $group => $modules)
                        @php $modules = collect($modules)->filter(fn ($m) => \App\Support\Permissions::canSeeRoute($user, $m['route']))->values(); @endphp
                        @continue($modules->isEmpty())
                        <div class="nav-group" x-data="{ open: true }">
                            <button @click="open = !open"
                                    class="flex w-full items-center gap-1.5 px-2.5 py-1 text-[11px] font-semibold uppercase tracking-wider text-slate-400 transition hover:text-slate-600">
                                @include('partials.icon', ['name' => $groupIcons[$group] ?? 'grid', 'class' => 'h-3.5 w-3.5'])
                                <span class="flex-1 text-left">{{ $group }}</span>
                                <span class="transition-transform" :class="open ? '' : '-rotate-90'">
                                    @include('partials.icon', ['name' => 'chevron', 'class' => 'h-3.5 w-3.5'])
                                </span>
                            </button>
                            <div x-show="open" class="nav-group-body mt-0.5 space-y-px">
                                @foreach($modules as $module)
                                    @php
                                        // Route::has guard: a catalog entry whose route
                                        // is not registered yet falls back to the
                                        // module page instead of crashing the sidebar
                                        $href = $module['route'] && \Illuminate\Support\Facades\Route::has($module['route'])
                                            ? (($module['tenant'] ?? false)
                                                ? route($module['route'], $tenant)
                                                : route($module['route']))
                                            : route('tenant.module', [$tenant, $module['no']]);
                                        // duplicate routes (orders, invoices…) highlight once
                                        $isActive = $module['route'] && $currentRoute === $module['route']
                                            && ! in_array($module['route'], $seenRoutes, true);
                                        if ($module['route']) $seenRoutes[] = $module['route'];
                                    @endphp
                                    <a href="{{ $href }}" @click="sidebar = false"
                                       class="module-link nav-item {{ $isActive ? 'nav-item-active' : '' }}">
                                        @include('partials.icon', ['name' => $routeIcons[$module['route']] ?? $groupIcons[$group] ?? 'grid', 'class' => 'h-[18px] w-[18px] shrink-0 ' . ($isActive ? 'text-indigo-600' : 'text-slate-400')])
                                        <span class="flex-1 truncate">{{ $module['name'] }}</span>
                                        @unless($module['route'])
                                            <span class="badge-slate">Soon</span>
                                        @endunless
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                    <p id="module-search-empty" class="hidden px-2.5 py-2 text-[13px] text-slate-400">No modules match.</p>
                </nav>

                {{-- plan card --}}
                @if($user->hasPermission('subscription.view'))
                <div class="border-t border-slate-200 p-3">
                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-3">
                        <div class="flex items-baseline justify-between gap-2">
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Current plan</p>
                            <p class="text-[12px] font-medium text-slate-500">₹{{ number_format($plan?->price ?? 0) }}/mo</p>
                        </div>
                        <p class="mt-0.5 text-sm font-bold">{{ $plan?->name ?? 'Free' }}</p>
                        @if($productUsage !== null)
                            <div class="mt-2.5 h-1.5 overflow-hidden rounded-full bg-slate-200">
                                <div class="h-full rounded-full bg-indigo-600" style="width: {{ $productUsage }}%"></div>
                            </div>
                            <p class="mt-1.5 text-[11.5px] text-slate-500">
                                {{ number_format($productCount) }} of {{ number_format($plan->max_products) }} {{ $catalogLabel }}
                            </p>
                        @endif
                        <a href="{{ route('tenant.subscription', $tenant) }}" class="btn-secondary mt-3 w-full !py-1.5 text-[13px]">
                            Upgrade plan
                            @include('partials.icon', ['name' => 'arrow', 'class' => 'h-3.5 w-3.5'])
                        </a>
                    </div>
                </div>
                @endif
            </div>
        </aside>
        <div x-show="sidebar" x-cloak @click="sidebar = false" class="fixed inset-0 z-30 bg-slate-900/50 lg:hidden"></div>

        {{-- ===== main ===== --}}
        <div class="min-w-0 flex-1 lg:ml-[260px]">
            <header class="sticky top-0 z-20 border-b border-slate-200 bg-white/90 backdrop-blur">
                <div class="mx-auto flex h-14 max-w-[1440px] items-center gap-3 px-4 sm:px-6">
                    <button @click="sidebar = true" class="rounded-md p-1.5 text-slate-600 hover:bg-slate-100 lg:hidden" aria-label="Open menu">
                        @include('partials.icon', ['name' => 'menu', 'class' => 'h-5 w-5'])
                    </button>

                    {{-- breadcrumb: tenant / heading --}}
                    <nav class="flex min-w-0 items-center gap-1.5 text-sm" aria-label="Breadcrumb">
                        <a href="{{ $homeUrl }}" class="hidden shrink-0 font-medium text-slate-500 hover:text-slate-900 sm:block">{{ $tenant->name }}</a>
                        <span class="hidden shrink-0 -rotate-90 text-slate-300 sm:block">
                            @include('partials.icon', ['name' => 'chevron', 'class' => 'h-3.5 w-3.5'])
                        </span>
                        <h1 class="truncate font-semibold text-slate-900">@yield('heading', 'Dashboard')</h1>
                    </nav>

                    {{-- product search --}}
                    @if($user->hasPermission('menu.view'))
                    <form method="GET" action="{{ route('tenant.products.index', $tenant) }}" class="ml-auto hidden w-64 md:block xl:w-80">
                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 left-2.5 flex items-center text-slate-400">
                                @include('partials.icon', ['name' => 'search', 'class' => 'h-4 w-4'])
                            </span>
                            <input name="search" type="text" placeholder="Search {{ $catalogLabel }}…" class="input !py-1.5 !pl-8 text-[13px]">
                        </div>
                    </form>
                    @endif

                    <div class="ml-auto flex items-center gap-2 md:ml-0">
                        @if($user->hasPermission('notifications.view'))
                        <a href="{{ route('tenant.notifications', $tenant) }}"
                           class="relative rounded-md p-2 text-slate-500 transition hover:bg-slate-100 hover:text-slate-900" title="Notifications" aria-label="Notifications">
                            @include('partials.icon', ['name' => 'bell', 'class' => 'h-5 w-5'])
                            @if($unreadCount)
                                <span class="absolute right-1 top-1 grid h-4 min-w-4 place-items-center rounded-full bg-rose-500 px-1 text-[10px] font-bold leading-none text-white">{{ $unreadCount > 99 ? '99+' : $unreadCount }}</span>
                            @endif
                        </a>
                        @endif
                        <div class="hidden items-center gap-2.5 border-l border-slate-200 pl-3 sm:flex">
                            <span class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-indigo-50 text-[12px] font-bold text-indigo-700 ring-1 ring-inset ring-indigo-600/20">{{ $initials }}</span>
                            <span class="hidden leading-tight xl:block">
                                <span class="block max-w-[160px] truncate text-[13px] font-semibold">{{ $user->name }}</span>
                                <span class="block text-[11.5px] capitalize text-slate-500">{{ $user->role }}</span>
                            </span>
                        </div>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button class="btn-secondary !px-3 !py-1.5 text-[13px]">Logout</button>
                        </form>
                    </div>
                </div>
            </header>

            <main class="mx-auto max-w-[1440px] p-4 sm:p-6">
                @if(session('impersonator_id'))
                    <div class="mb-4 flex flex-wrap items-center gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                        <strong>Super admin view:</strong>
                        <span>You are inside {{ $tenant->name }} as its owner. Actions are audit-logged.</span>
                        <form method="POST" action="{{ route('admin.stop-impersonate') }}" class="ml-auto">@csrf
                            <button class="btn-secondary !py-1.5">Exit to Super Admin</button>
                        </form>
                    </div>
                @endif
                @foreach(\App\Models\Announcement::forTenant($tenant) as $announcement)
                    <div class="mb-4 rounded-xl border border-indigo-100 bg-indigo-50 px-4 py-3 text-sm text-indigo-900">
                        <strong>{{ $announcement->title }}</strong>
                        <span class="block text-indigo-800/80">{{ $announcement->body }}</span>
                    </div>
                @endforeach
                @yield('content')
            </main>
        </div>
    </div>

    <script>
        // sidebar module search: expand groups while filtering, hide empty ones
        (function () {
            const input = document.getElementById('module-search');
            if (!input) return;
            input.addEventListener('input', function () {
                const q = this.value.trim().toLowerCase();
                let anyVisible = false;
                document.querySelectorAll('.nav-group').forEach(function (group) {
                    let groupVisible = false;
                    group.querySelectorAll('.module-link').forEach(function (link) {
                        const show = !q || link.textContent.toLowerCase().includes(q);
                        link.style.display = show ? '' : 'none';
                        if (show) groupVisible = true;
                    });
                    if (q) group.querySelector('.nav-group-body').style.display = '';
                    group.style.display = groupVisible ? '' : 'none';
                    if (groupVisible) anyVisible = true;
                });
                document.getElementById('module-search-empty').classList.toggle('hidden', anyVisible);
            });
            document.addEventListener('keydown', function (e) {
                if (e.key === '/' && !/INPUT|TEXTAREA|SELECT/.test(document.activeElement.tagName)) {
                    e.preventDefault();
                    if (window.innerWidth < 1024) window.dispatchEvent(new CustomEvent('open-sidebar'));
                    input.focus();
                }
            });
        })();
    </script>
    @stack('scripts')
</body>
</html>
