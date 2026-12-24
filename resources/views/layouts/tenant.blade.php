<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — {{ $tenant->name }} | JM Company</title>
    <link rel="icon" href="{{ asset('images/logo.webp') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    @stack('head')
</head>
<body class="font-sans bg-slate-100 text-slate-800 antialiased" x-data="{ sidebar: false }">
    @if(session('success'))
        <div id="flash-data" data-type="success" data-message="{{ session('success') }}"></div>
    @elseif(session('error'))
        <div id="flash-data" data-type="error" data-message="{{ session('error') }}"></div>
    @endif

    <div class="flex min-h-screen">
        {{-- ===== glass dark sidebar with all 65 modules ===== --}}
        <aside class="fixed inset-y-0 left-0 z-40 w-72 -translate-x-full lg:translate-x-0 transition-transform"
               :class="sidebar && 'translate-x-0'">
            <div class="h-full flex flex-col text-white"
                 style="background: linear-gradient(180deg,#0f172a 0%,#1e1b4b 55%,#164e63 100%)">
                <a href="{{ route('tenant.dashboard', $tenant) }}" class="flex items-center gap-3 px-5 py-5">
                    <img src="{{ asset('images/logo.webp') }}" alt="JM Company" class="h-11 w-11 rounded-xl object-cover ring-2 ring-white/20">
                    <span>
                        <span class="block font-extrabold leading-tight">{{ $tenant->name }}</span>
                        <span class="block text-xs text-cyan-300">/{{ $tenant->slug }} · {{ ucfirst($tenant->business_type) }}</span>
                    </span>
                </a>

                <div class="px-4 pb-3">
                    <input id="module-search" type="text" placeholder="Search 65 modules..."
                           class="w-full glass rounded-xl px-4 py-2 text-sm placeholder-slate-400 outline-none focus:ring-2 focus:ring-cyan-400">
                </div>

                <nav class="sidebar-scroll flex-1 overflow-y-auto px-3 pb-6 space-y-4">
                    @foreach(\App\Support\Modules::groups() as $group => $modules)
                        <div x-data="{ open: {{ $loop->iteration <= 9 ? 'true' : 'false' }} }">
                            <button @click="open = !open"
                                    class="w-full flex items-center justify-between px-2 py-1 text-[11px] font-bold uppercase tracking-widest text-slate-400 hover:text-white">
                                {{ $group }}
                                <span x-text="open ? '−' : '+'"></span>
                            </button>
                            <div x-show="open" class="mt-1 space-y-0.5">
                                @foreach($modules as $module)
                                    @php
                                        $href = $module['route']
                                            ? (($module['tenant'] ?? false)
                                                ? route($module['route'], $tenant)
                                                : route($module['route']))
                                            : route('tenant.module', [$tenant, $module['no']]);
                                    @endphp
                                    <a href="{{ $href }}"
                                       class="module-link flex items-center gap-2.5 rounded-lg px-3 py-2 text-sm transition
                                              {{ request()->routeIs($module['route'] ?? 'none') ? 'brand-gradient font-semibold shadow-lg shadow-indigo-900/40' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}">
                                        <span class="text-[10px] font-bold text-cyan-300 w-5">{{ $module['no'] }}</span>
                                        <span class="flex-1 truncate">{{ $module['name'] }}</span>
                                        @unless($module['route'])
                                            <span class="text-[9px] font-bold uppercase bg-white/10 text-slate-300 rounded-full px-1.5 py-0.5">Soon</span>
                                        @endunless
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </nav>

                <div class="p-4">
                    <div class="glass rounded-2xl p-4">
                        <p class="text-xs text-slate-300">Current plan</p>
                        <p class="font-bold">{{ $tenant->plan?->name ?? 'Free' }}
                            <span class="text-cyan-300 text-sm">₹{{ number_format($tenant->plan?->price ?? 0) }}/mo</span></p>
                        <a href="{{ route('tenant.subscription', $tenant) }}"
                           class="mt-2 inline-block text-xs font-semibold text-cyan-300 hover:text-cyan-200">Upgrade plan →</a>
                    </div>
                </div>
            </div>
        </aside>
        <div x-show="sidebar" @click="sidebar = false" class="fixed inset-0 z-30 bg-black/50 lg:hidden"></div>

        {{-- ===== main content ===== --}}
        <div class="flex-1 lg:ml-72 min-w-0">
            <header class="sticky top-0 z-20 bg-white/80 backdrop-blur border-b border-slate-200">
                <div class="flex items-center gap-3 px-4 sm:px-6 py-3">
                    <button @click="sidebar = true" class="lg:hidden text-2xl leading-none">☰</button>
                    <h1 class="text-lg sm:text-xl font-extrabold truncate">@yield('heading', 'Dashboard')</h1>
                    <div class="ml-auto flex items-center gap-3">
                        <span class="hidden sm:inline-flex text-xs font-bold uppercase tracking-wide bg-indigo-50 text-indigo-600 rounded-full px-3 py-1">
                            {{ auth()->user()->role }}
                        </span>
                        <a href="{{ route('tenant.notifications', $tenant) }}" class="relative text-xl" title="Notifications">🔔
                            @php $unreadCount = $tenant->appNotifications()->whereNull('read_at')->count(); @endphp
                            @if($unreadCount)
                                <span class="absolute -top-1.5 -right-2 bg-rose-500 text-white text-[10px] font-bold rounded-full px-1.5 py-0.5">{{ $unreadCount }}</span>
                            @endif
                        </a>
                        <span class="hidden md:block text-sm font-semibold">{{ auth()->user()->name }}</span>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button class="btn-ghost !px-3 !py-1.5 text-sm">Logout</button>
                        </form>
                    </div>
                </div>
            </header>

            <main class="p-4 sm:p-6">
                @yield('content')
            </main>
        </div>
    </div>
    @stack('scripts')
</body>
</html>
