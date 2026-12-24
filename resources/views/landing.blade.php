@extends('layouts.app')
@section('title', 'JM Company')
@section('content')

{{-- ===== nav ===== --}}
<header class="sticky top-0 z-30 bg-white/85 backdrop-blur border-b border-slate-100">
    <div class="max-w-7xl mx-auto flex items-center gap-3 px-4 sm:px-6 py-3">
        <img src="{{ asset('images/logo.webp') }}" alt="JM Company" class="h-10 w-10 rounded-xl object-cover">
        <span class="font-extrabold text-lg">JM <span class="brand-text">Company</span></span>
        <nav class="ml-auto hidden md:flex items-center gap-6 text-sm font-semibold text-slate-600">
            <a href="#features" class="hover:text-indigo-600">Features</a>
            <a href="#modules" class="hover:text-indigo-600">65 Modules</a>
            <a href="#pricing" class="hover:text-indigo-600">Pricing</a>
            <a href="#demo" class="hover:text-indigo-600">Live Demo</a>
        </nav>
        <div class="ml-auto md:ml-6 flex items-center gap-2">
            @auth
                <a href="{{ auth()->user()->homeUrl() }}" class="btn-primary !py-2">Open Dashboard</a>
            @else
                <a href="{{ route('login') }}" class="btn-ghost !py-2">Login</a>
                <a href="{{ route('register') }}" class="btn-primary !py-2">Start Free</a>
            @endauth
        </div>
    </div>
</header>

{{-- ===== hero ===== --}}
<section class="relative overflow-hidden text-white"
         style="background: radial-gradient(900px 500px at 85% -10%, rgba(6,182,212,.45), transparent 60%), linear-gradient(135deg,#0f172a,#312e81 60%,#155e75)">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 py-16 sm:py-24 grid lg:grid-cols-2 gap-12 items-center">
        <div>
            <span class="glass inline-block rounded-full px-4 py-1.5 text-xs font-bold uppercase tracking-widest text-cyan-200">
                65 modules · One ERP
            </span>
            <h1 class="mt-5 text-4xl sm:text-6xl font-extrabold leading-tight">
                Your whole business,<br><span class="text-cyan-300">one smart dashboard.</span>
            </h1>
            <p class="mt-5 text-lg text-slate-300 max-w-xl">
                Bakery, cafe, restaurant, salon, kirana or pharmacy — create your account,
                get your own URL, upload your menu photo and AI adds every product.
                Billing, invoice design, CRM, inventory and reports included.
            </p>
            <div class="mt-8 flex flex-wrap gap-3">
                <a href="{{ route('register') }}" class="btn-primary text-base !px-7 !py-3.5">Create Free Account</a>
                <form method="POST" action="{{ route('demo.login') }}">
                    @csrf
                    <button class="glass rounded-xl px-7 py-3.5 font-semibold hover:bg-white/15 transition">
                        ▶ Try Live Demo
                    </button>
                </form>
            </div>
            <p class="mt-4 text-sm text-slate-400">No card needed · 14-day Growth trial · Demo: demo@jmcompany.in</p>
        </div>
        <div class="relative">
            <div class="glass rounded-3xl p-3 rotate-1 shadow-2xl">
                <img src="{{ asset('images/logo.webp') }}" alt="JM Company ERP"
                     class="rounded-2xl w-full aspect-[4/3] object-cover">
            </div>
            <div class="glass absolute -bottom-5 -left-3 sm:left-6 rounded-2xl px-5 py-3 shadow-xl">
                <p class="text-xs text-slate-300">Today's sales</p>
                <p class="text-2xl font-extrabold">₹12,480 <span class="text-sm text-emerald-300">▲ 18%</span></p>
            </div>
            <div class="glass absolute -top-4 right-4 rounded-2xl px-4 py-2.5 shadow-xl text-sm font-semibold">
                /sweet-bakery <span class="text-cyan-300">● live</span>
            </div>
        </div>
    </div>
</section>

{{-- ===== features ===== --}}
<section id="features" class="max-w-7xl mx-auto px-4 sm:px-6 py-16 sm:py-20">
    <h2 class="text-3xl sm:text-4xl font-extrabold text-center">Built for real shops, <span class="brand-text">not just demos</span></h2>
    <div class="mt-10 grid sm:grid-cols-2 lg:grid-cols-3 gap-5">
        @foreach([
            ['Your own URL', 'Every business gets its own workspace like /sweet-bakery with fully isolated data.'],
            ['AI Menu Import', 'Upload menu photo or PDF — AI reads products and prices and adds them to your ERP.'],
            ['Invoice Designer', 'Design your invoice your way: logo, colors, template, GST format and footer note.'],
            ['Fast Billing POS', 'Counter billing, tables, KOT, split bill, UPI/cash/card and day-close in seconds.'],
            ['CRM & Loyalty', 'Customer history, loyalty points, birthday reminders and WhatsApp offers.'],
            ['Inventory & Reports', 'Stock, low-stock alerts, suppliers, GST report and profit/loss — always ready.'],
        ] as [$title, $text])
            <div class="card p-6 hover:shadow-xl hover:-translate-y-0.5 transition">
                <div class="h-11 w-11 rounded-xl brand-gradient text-white grid place-items-center font-extrabold">{{ $loop->iteration }}</div>
                <h3 class="mt-4 font-bold text-lg">{{ $title }}</h3>
                <p class="mt-1.5 text-slate-500 text-sm leading-relaxed">{{ $text }}</p>
            </div>
        @endforeach
    </div>
</section>

{{-- ===== 65 modules teaser ===== --}}
<section id="modules" class="bg-slate-900 text-white py-16 sm:py-20">
    <div class="max-w-7xl mx-auto px-4 sm:px-6">
        <h2 class="text-3xl sm:text-4xl font-extrabold text-center">65 modules, <span class="text-cyan-300">all live 🎉</span></h2>
        <p class="text-center text-slate-400 mt-3">Complete ERP: POS, AI menu import, invoice designer, CRM, inventory, payroll, reports, analytics and a WhatsApp storefront — 65/65 modules live.</p>
        <div class="mt-10 grid sm:grid-cols-2 lg:grid-cols-3 gap-5">
            @foreach($moduleGroups as $group => $modules)
                <div class="glass rounded-2xl p-5">
                    <h3 class="font-bold text-cyan-300">{{ $group }}</h3>
                    <ul class="mt-3 space-y-1.5 text-sm text-slate-300">
                        @foreach($modules as $module)
                            <li class="flex items-center gap-2">
                                <span class="text-[10px] font-bold text-slate-500 w-5">{{ $module['no'] }}</span>
                                <span class="flex-1">{{ $module['name'] }}</span>
                                @if($module['route'])
                                    <span class="text-[10px] font-bold bg-emerald-500/20 text-emerald-300 rounded-full px-2 py-0.5">LIVE</span>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </div>
    </div>
</section>

{{-- ===== demo tenants ===== --}}
<section id="demo" class="max-w-7xl mx-auto px-4 sm:px-6 py-16">
    <h2 class="text-3xl font-extrabold text-center">Businesses already on <span class="brand-text">JM Company</span></h2>
    <div class="mt-8 grid sm:grid-cols-3 gap-5 max-w-4xl mx-auto">
        @forelse($demoTenants as $tenant)
            <div class="card p-6 text-center">
                <div class="mx-auto h-14 w-14 rounded-2xl brand-gradient text-white grid place-items-center text-xl font-extrabold">
                    {{ strtoupper(substr($tenant->name, 0, 1)) }}
                </div>
                <h3 class="mt-3 font-bold">{{ $tenant->name }}</h3>
                <p class="text-sm text-slate-500 capitalize">{{ $tenant->business_type }} · {{ $tenant->city ?? 'India' }}</p>
                <p class="mt-2 text-xs font-mono text-indigo-600">/{{ $tenant->slug }}</p>
            </div>
        @empty
            <p class="text-center text-slate-500 sm:col-span-3">Demo businesses loading...</p>
        @endforelse
    </div>
</section>

{{-- ===== pricing ===== --}}
<section id="pricing" class="max-w-7xl mx-auto px-4 sm:px-6 pb-20">
    <h2 class="text-3xl sm:text-4xl font-extrabold text-center">Simple pricing</h2>
    <div class="mt-10 grid md:grid-cols-3 gap-5 max-w-5xl mx-auto items-stretch">
        @foreach($plans as $plan)
            <div class="card p-7 flex flex-col {{ $plan->slug === 'growth' ? 'ring-2 ring-indigo-500 shadow-xl scale-[1.02]' : '' }}">
                @if($plan->slug === 'growth')
                    <span class="self-start text-xs font-bold bg-indigo-600 text-white rounded-full px-3 py-1 mb-3">MOST POPULAR</span>
                @endif
                <h3 class="font-extrabold text-xl">{{ $plan->name }}</h3>
                <p class="mt-2"><span class="text-4xl font-extrabold">₹{{ number_format($plan->price) }}</span>
                    <span class="text-slate-500">/month</span></p>
                <ul class="mt-5 space-y-2 text-sm text-slate-600 flex-1">
                    @foreach($plan->features ?? [] as $feature)
                        <li>✓ {{ $feature }}</li>
                    @endforeach
                    <li>✓ {{ $plan->max_users }} users · {{ number_format($plan->max_products) }} products</li>
                </ul>
                <a href="{{ route('register') }}" class="{{ $plan->slug === 'growth' ? 'btn-primary' : 'btn-ghost' }} mt-6 w-full">
                    Start with {{ $plan->name }}
                </a>
            </div>
        @endforeach
    </div>
</section>

<footer class="bg-slate-900 text-slate-400 py-10">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 flex flex-col sm:flex-row items-center gap-4">
        <span class="flex items-center gap-2 text-white font-bold">
            <img src="{{ asset('images/logo.webp') }}" class="h-8 w-8 rounded-lg object-cover" alt=""> JM Company
        </span>
        <span class="text-sm">Smart Business ERP · Made in Morbi, Gujarat</span>
        <span class="sm:ml-auto text-sm">Demo login: demo@jmcompany.in / password</span>
    </div>
</footer>
@endsection
