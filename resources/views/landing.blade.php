@extends('layouts.app')
@section('title', 'JM Company')
@section('content')
@php
    $cafePhoto   = \App\Support\ProductImages::cover('cafe');
    $bakeryPhoto = 'https://images.unsplash.com/photo-1509440159596-0249088772ff?w=1200&q=80&auto=format&fit=crop';
    $posPhoto    = 'https://images.unsplash.com/photo-1556742049-0cfed4f6a45d?w=1200&q=80&auto=format&fit=crop';
    $invoicePhoto = 'https://images.unsplash.com/photo-1554224155-6726b3ff858f?w=1200&q=80&auto=format&fit=crop';
    $moduleTotal = collect($moduleGroups)->flatten(1)->count();
@endphp

{{-- ===== announcement bar ===== --}}
<div class="bg-slate-900 text-slate-200" x-data="{ show: true }" x-show="show">
    <div class="mx-auto flex max-w-7xl items-center justify-center gap-3 px-4 py-2 text-center text-[13px] sm:px-6">
        <span class="badge bg-indigo-600 text-white ring-indigo-500">New</span>
        <p class="truncate">
            AI menu import is live — upload a menu photo, get your full product list.
            <a href="{{ route('register') }}" class="font-semibold text-white underline decoration-indigo-400 underline-offset-2 hover:decoration-white">Start free, 14-day Growth trial</a>
        </p>
        <button type="button" @click="show = false" aria-label="Dismiss announcement"
                class="ml-1 shrink-0 rounded p-1 text-slate-400 transition hover:bg-white/10 hover:text-white">
            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" d="M6 6l12 12M18 6L6 18"/></svg>
        </button>
    </div>
</div>

{{-- ===== nav ===== --}}
<header class="sticky top-0 z-40 border-b border-slate-200 bg-white/90 backdrop-blur" x-data="{ open: false }">
    <div class="mx-auto flex h-16 max-w-7xl items-center gap-3 px-4 sm:px-6">
        <a href="{{ route('landing') }}" class="flex items-center gap-2.5">
            <img loading="lazy" decoding="async" src="{{ asset('images/logo-mark.png') }}" alt="JM" class="h-9 w-12 rounded-lg object-contain bg-white p-0.5 lg:hidden">
            <img loading="lazy" decoding="async" src="{{ asset('images/logo.webp') }}" alt="JM Company" class="hidden h-12 w-20 rounded-lg object-contain bg-white lg:block">
            <span class="text-[17px] font-bold tracking-tight text-slate-900">JM Company</span>
            <span class="badge-slate badge hidden xl:inline-flex">Smart Business ERP</span>
        </a>

        <nav class="ml-8 hidden items-center gap-1 text-sm font-medium text-slate-600 lg:flex">
            @foreach([['#features', 'Features'], ['#modules', $moduleTotal . ' Modules'], ['#demo', 'Live Demo'], ['#trust', 'Trust'], ['#pricing', 'Pricing'], ['#faq', 'FAQ']] as [$href, $label])
                <a href="{{ $href }}" class="rounded-md px-3 py-2 transition hover:bg-slate-100 hover:text-slate-900">{{ $label }}</a>
            @endforeach
        </nav>

        <div class="ml-auto flex items-center gap-2">
            @auth
                <a href="{{ auth()->user()->homeUrl() }}" class="btn-primary">
                    Open Dashboard
                    @include('partials.icon', ['name' => 'arrow', 'class' => 'h-4 w-4'])
                </a>
            @else
                <a href="{{ route('login') }}" class="btn-secondary hidden sm:inline-flex">Login</a>
                <a href="{{ route('register') }}" class="btn-primary">Start Free</a>
            @endauth
            <button type="button" @click="open = !open" aria-label="Toggle menu"
                    class="rounded-lg p-2 text-slate-600 ring-1 ring-inset ring-slate-300 lg:hidden">
                @include('partials.icon', ['name' => 'menu', 'class' => 'h-5 w-5'])
            </button>
        </div>
    </div>

    <nav x-show="open" x-cloak @click="open = false"
         class="space-y-1 border-t border-slate-200 bg-white px-4 py-3 text-sm font-medium text-slate-700 lg:hidden">
        @foreach([['#features', 'Features'], ['#modules', $moduleTotal . ' Modules'], ['#demo', 'Live Demo'], ['#trust', 'Trust'], ['#pricing', 'Pricing'], ['#faq', 'FAQ']] as [$href, $label])
            <a href="{{ $href }}" class="block rounded-md px-3 py-2 hover:bg-slate-100">{{ $label }}</a>
        @endforeach
        @guest
            <a href="{{ route('login') }}" class="block rounded-md px-3 py-2 hover:bg-slate-100">Login</a>
        @endguest
    </nav>
</header>

{{-- ===== hero ===== --}}
<section class="overflow-hidden bg-white">
    <div class="mx-auto grid max-w-7xl items-center gap-12 px-4 pb-16 pt-12 sm:px-6 lg:grid-cols-[1fr_1.08fr] lg:pb-20 lg:pt-16">
        <div>
            <span class="badge-indigo badge !px-3 !py-1 !text-[12px]">
                @include('partials.icon', ['name' => 'sparkles', 'class' => 'h-3.5 w-3.5'])
                {{ $moduleTotal }} modules · One ERP for your shop
            </span>
            <h1 class="mt-5 text-4xl font-bold leading-[1.08] tracking-tight text-slate-900 sm:text-[52px]">
                Your whole business,<br>
                <span class="text-indigo-600">one smart dashboard.</span>
            </h1>
            <p class="mt-5 max-w-xl text-[17px] leading-relaxed text-slate-600">
                Bakery, cafe, restaurant, salon, kirana or pharmacy — create your account,
                get your own URL, upload your menu photo and AI adds every product.
                Billing, invoice design, CRM, inventory and reports included.
            </p>

            <div class="mt-8 flex flex-wrap items-center gap-3">
                <a href="{{ route('register') }}" class="btn-primary !px-6 !py-3 !text-[15px]">
                    Create Free Account
                    @include('partials.icon', ['name' => 'arrow', 'class' => 'h-4 w-4'])
                </a>
                <form method="POST" action="{{ route('demo.login') }}">
                    @csrf
                    <button class="btn-secondary !px-6 !py-3 !text-[15px]">
                        @include('partials.icon', ['name' => 'store', 'class' => 'h-5 w-5 text-indigo-600'])
                        Try Live Demo
                    </button>
                </form>
            </div>

            <ul class="mt-6 flex flex-wrap gap-x-5 gap-y-2 text-[13.5px] font-medium text-slate-500">
                @foreach(['No card needed', '14-day Growth trial', 'GST-ready invoices', 'Setup in 2 minutes'] as $point)
                    <li class="flex items-center gap-1.5">
                        @include('partials.icon', ['name' => 'check', 'class' => 'h-4 w-4 text-emerald-600'])
                        {{ $point }}
                    </li>
                @endforeach
            </ul>

            <div class="mt-9 flex flex-wrap items-center gap-3 border-t border-slate-100 pt-6">
                <span class="flex -space-x-2">
                    @foreach(['bakery', 'cafe', 'restaurant', 'salon'] as $type)
                        <img loading="lazy" decoding="async" src="{{ \App\Support\ProductImages::cover($type) }}" alt=""
                             class="h-9 w-9 rounded-full object-cover ring-2 ring-white">
                    @endforeach
                </span>
                <p class="min-w-0 flex-1 break-words text-[13.5px] leading-snug text-slate-500">
                    <span class="font-semibold text-slate-900">Demo workspace live:</span>
                    Tea Post Cafe at <span class="font-mono text-indigo-600">/tea-post-cafe</span><br>
                    Login <span class="font-medium text-slate-700">cafe@jmcompany.in</span>
                </p>
            </div>
        </div>

        {{-- browser-frame dashboard mock --}}
        <div class="relative">
            <div class="card overflow-hidden !rounded-2xl shadow-lift">
                <div class="flex items-center gap-3 border-b border-slate-200 bg-slate-50 px-4 py-2.5">
                    <span class="flex gap-1.5">
                        <span class="h-2.5 w-2.5 rounded-full bg-slate-300"></span>
                        <span class="h-2.5 w-2.5 rounded-full bg-slate-300"></span>
                        <span class="h-2.5 w-2.5 rounded-full bg-slate-300"></span>
                    </span>
                    <span class="flex items-center gap-1.5 rounded-md bg-white px-2.5 py-1 font-mono text-[12px] text-slate-500 ring-1 ring-inset ring-slate-200">
                        @include('partials.icon', ['name' => 'pin', 'class' => 'h-3.5 w-3.5 text-slate-400'])
                        jmcompany.in/tea-post-cafe
                    </span>
                    <span class="badge-green badge ml-auto"><span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>Live</span>
                </div>

                <div class="grid grid-cols-[52px_1fr] sm:grid-cols-[168px_1fr]">
                    {{-- mini sidebar --}}
                    <div class="space-y-1 border-r border-slate-200 bg-white p-2.5 sm:p-3">
                        <div class="mb-2 flex items-center gap-2 px-1.5">
                            <img loading="lazy" decoding="async" src="{{ asset('images/logo-mark.png') }}" alt="" class="h-6 w-6 rounded-md object-contain bg-white p-0.5">
                            <span class="hidden text-[13px] font-bold text-slate-900 sm:block">Tea Post Cafe</span>
                        </div>
                        @foreach([['home', 'Dashboard', true], ['cart', 'Billing POS', false], ['cube', 'Products', false], ['receipt', 'Invoices', false], ['users', 'Customers', false], ['chart', 'Reports', false], ['cog', 'Settings', false]] as [$icon, $label, $active])
                            <span class="nav-item !px-2 {{ $active ? 'nav-item-active' : '' }}">
                                @include('partials.icon', ['name' => $icon, 'class' => 'h-[18px] w-[18px] shrink-0'])
                                <span class="hidden truncate sm:block">{{ $label }}</span>
                            </span>
                        @endforeach
                    </div>

                    {{-- mini main --}}
                    <div class="min-w-0 bg-slate-50 p-3.5 sm:p-5">
                        <div class="flex items-center justify-between gap-3">
                            <div>
                                <p class="text-[15px] font-bold tracking-tight text-slate-900">Today at Tea Post Cafe</p>
                                <p class="text-[12px] text-slate-500">Counter open · Day-close pending</p>
                            </div>
                            <span class="btn-primary pointer-events-none hidden !px-3 !py-1.5 !text-[12.5px] sm:inline-flex">
                                @include('partials.icon', ['name' => 'plus', 'class' => 'h-3.5 w-3.5']) New Bill
                            </span>
                        </div>

                        <div class="mt-4 grid grid-cols-3 gap-2.5 sm:gap-3">
                            @foreach([['Sales today', '₹12,480', '+18%', 'badge-green'], ['Bills', '86', 'avg ₹145', 'badge-slate'], ['Low stock', '4 items', 'reorder', 'badge-amber']] as [$label, $value, $hint, $badge])
                                <div class="card p-3">
                                    <p class="kpi-label truncate">{{ $label }}</p>
                                    <p class="mt-0.5 truncate text-[17px] font-bold tracking-tight text-slate-900 sm:text-xl">{{ $value }}</p>
                                    <span class="{{ $badge }} badge mt-1">{{ $hint }}</span>
                                </div>
                            @endforeach
                        </div>

                        <div class="card mt-3 overflow-hidden">
                            <img loading="lazy" decoding="async" src="{{ $cafePhoto }}" alt="Tea Post Cafe cafe counter" class="h-24 w-full object-cover sm:h-28">
                            <table class="w-full">
                                <tbody>
                                    @foreach([['#1042', 'Truffle Cake 1kg', '₹650', 'Paid', 'badge-green'], ['#1041', 'Cold Coffee × 2', '₹360', 'UPI', 'badge-indigo'], ['#1040', 'Croissant × 4', '₹320', 'Paid', 'badge-green']] as [$no, $item, $amount, $status, $badge])
                                        <tr>
                                            <td class="td !py-2 font-mono !text-[12.5px] text-slate-400">{{ $no }}</td>
                                            <td class="td !py-2 font-medium text-slate-800">{{ $item }}</td>
                                            <td class="td !py-2 text-right font-semibold text-slate-900">{{ $amount }}</td>
                                            <td class="td !py-2 text-right"><span class="{{ $badge }} badge">{{ $status }}</span></td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            {{-- floating KPI cards --}}
            <div class="card relative mt-4 flex max-w-full items-center gap-3 !rounded-xl px-4 py-3 shadow-lift sm:absolute sm:-bottom-5 sm:left-3 sm:mt-0 lg:-left-5">
                <span class="grid h-9 w-9 place-items-center rounded-lg bg-indigo-50 text-indigo-600">
                    @include('partials.icon', ['name' => 'wallet', 'class' => 'h-5 w-5'])
                </span>
                <span>
                    <span class="block text-[11.5px] font-medium text-slate-500">Today's sales</span>
                    <span class="block text-[16px] font-bold leading-tight text-slate-900">₹12,480
                        <span class="text-[12px] font-semibold text-emerald-600">+18% vs yesterday</span>
                    </span>
                </span>
            </div>
            <div class="card absolute -top-4 right-3 hidden items-center gap-2.5 !rounded-xl px-3.5 py-2.5 shadow-lift sm:flex">
                <span class="grid h-8 w-8 place-items-center rounded-lg bg-emerald-50 text-emerald-600">
                    @include('partials.icon', ['name' => 'qr', 'class' => 'h-[18px] w-[18px]'])
                </span>
                <span class="text-[12.5px] leading-tight">
                    <span class="block font-semibold text-slate-900">QR menu order</span>
                    <span class="block text-slate-500">Table 4 · ₹480 · just now</span>
                </span>
            </div>
        </div>
    </div>

    {{-- stats strip --}}
    <div class="border-y border-slate-200 bg-slate-50">
        <dl class="mx-auto grid max-w-7xl grid-cols-2 divide-slate-200 px-4 sm:px-6 lg:grid-cols-4 lg:divide-x">
            @foreach([[$moduleTotal, 'modules, all live'], ['6', 'business types supported'], ['2 min', 'from signup to first bill'], ['₹0', 'to start — free plan']] as [$value, $label])
                <div class="px-2 py-6 text-center lg:py-7">
                    <dd class="text-[28px] font-bold tracking-tight text-slate-900">{{ $value }}</dd>
                    <dt class="mt-0.5 text-[13px] font-medium text-slate-500">{{ $label }}</dt>
                </div>
            @endforeach
        </dl>
    </div>
</section>

{{-- ===== business types ===== --}}
<section class="bg-white">
    <div class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:py-16">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-[12.5px] font-semibold uppercase tracking-wider text-indigo-600">Built for your trade</p>
                <h2 class="mt-2 text-3xl font-bold tracking-tight text-slate-900">One ERP, tuned for six kinds of shops</h2>
            </div>
            <p class="max-w-md text-sm leading-relaxed text-slate-500">
                Pick your business type at signup and the workspace, menu structure and
                billing flow adjust to how your counter actually works.
            </p>
        </div>

        <div class="mt-9 grid grid-cols-2 gap-4 lg:grid-cols-3 xl:grid-cols-6">
            @foreach([
                ['bakery', 'Bakery', 'Cakes, pre-orders, custom designs'],
                ['cafe', 'Cafe', 'Tables, QR menu, KOT flow'],
                ['restaurant', 'Restaurant', 'Tables, kitchen display, split bill'],
                ['salon', 'Salon', 'Appointments, packages, staff'],
                ['kirana', 'Kirana', 'Fast billing, stock, udhaar dues'],
                ['pharmacy', 'Pharmacy', 'Batches, expiry, GST billing'],
            ] as [$type, $label, $text])
                <a href="{{ route('register') }}" class="card group overflow-hidden transition hover:-translate-y-0.5 hover:shadow-lift">
                    <img decoding="async" src="{{ \App\Support\ProductImages::cover($type) }}" alt="{{ $label }}"
                         class="h-24 w-full object-cover" loading="lazy">
                    <span class="block p-4">
                        <span class="flex items-center justify-between text-[15px] font-bold text-slate-900">
                            {{ $label }}
                            @include('partials.icon', ['name' => 'arrow', 'class' => 'h-4 w-4 text-slate-300 transition group-hover:text-indigo-600'])
                        </span>
                        <span class="mt-1 block text-[12.5px] leading-snug text-slate-500">{{ $text }}</span>
                    </span>
                </a>
            @endforeach
        </div>
    </div>
</section>

{{-- ===== feature sections (alternating) ===== --}}
<section id="features" class="scroll-mt-20 border-t border-slate-200 bg-slate-50">
    <div class="mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:py-20">
        <div class="mx-auto max-w-2xl text-center">
            <p class="text-[12.5px] font-semibold uppercase tracking-wider text-indigo-600">Why shops switch</p>
            <h2 class="mt-2 text-3xl font-bold tracking-tight text-slate-900 sm:text-4xl">Built for real shops, not just demos</h2>
            <p class="mt-3 text-[15.5px] leading-relaxed text-slate-500">
                The daily work of a counter — billing at rush hour, menu changes, GST at
                month-end — handled in one place, on any phone or computer.
            </p>
        </div>

        @php
            $featureRows = [
                [
                    'icon' => 'cart', 'eyebrow' => 'Billing POS',
                    'title' => 'Bill in seconds, even at rush hour',
                    'text' => 'A counter screen made for speed: tap products, take UPI, cash or card, print a thermal receipt and move to the next customer. Tables, KOT and split bills are built in for dine-in.',
                    'points' => ['Counter billing with tables, KOT and kitchen display', 'UPI, cash and card with split-bill support', 'Discounts, coupons and day-close summary', 'QR menu so customers order from their table'],
                    'photo' => $posPhoto, 'alt' => 'Customer paying at a shop counter',
                    'stat' => ['86 bills', 'in one demo day at Tea Post Cafe'],
                ],
                [
                    'icon' => 'sparkles', 'eyebrow' => 'AI Menu Import',
                    'title' => 'Your menu photo becomes your product list',
                    'text' => 'No typing 200 items by hand. Upload a photo or PDF of your existing menu and AI reads the products, categories and prices straight into your ERP — then you just review and save.',
                    'points' => ['Photo or PDF menu import with AI extraction', 'Categories, variants, add-ons and combos', 'Recipes that deduct raw material from stock', 'Real product photos matched automatically'],
                    'photo' => $bakeryPhoto, 'alt' => 'Fresh bread and bakery shelves',
                    'stat' => ['2 minutes', 'from signup to a ready-to-bill menu'],
                ],
                [
                    'icon' => 'receipt', 'eyebrow' => 'Invoices & Reports',
                    'title' => 'GST invoices that look like your brand',
                    'text' => 'Design your invoice your way — logo, colours, template, GST format and footer note. Every bill feeds live reports, so month-end GST and profit/loss are ready before your CA asks.',
                    'points' => ['Invoice designer with logo and theme colours', 'GST invoice PDF and thermal receipt formats', 'Refunds, credit notes and due-payment tracking', 'Sales, GST and profit/loss reports, always current'],
                    'photo' => $invoicePhoto, 'alt' => 'Working through invoices and accounts',
                    'stat' => ['₹12,480', 'tracked live on the demo dashboard today'],
                ],
            ];
        @endphp

        <div class="mt-14 space-y-14 lg:space-y-20">
            @foreach($featureRows as $row)
                <div class="grid items-center gap-8 lg:grid-cols-2 lg:gap-14">
                    <div class="{{ $loop->odd ? '' : 'lg:order-2' }}">
                        <span class="badge-indigo badge !px-3 !py-1 !text-[12px]">
                            @include('partials.icon', ['name' => $row['icon'], 'class' => 'h-3.5 w-3.5'])
                            {{ $row['eyebrow'] }}
                        </span>
                        <h3 class="mt-4 text-[26px] font-bold leading-tight tracking-tight text-slate-900 sm:text-3xl">{{ $row['title'] }}</h3>
                        <p class="mt-3 max-w-lg text-[15.5px] leading-relaxed text-slate-600">{{ $row['text'] }}</p>
                        <ul class="mt-6 space-y-3 text-[14.5px] font-medium text-slate-700">
                            @foreach($row['points'] as $point)
                                <li class="flex items-start gap-2.5">
                                    @include('partials.icon', ['name' => 'check', 'class' => 'mt-0.5 h-5 w-5 shrink-0 text-emerald-600'])
                                    {{ $point }}
                                </li>
                            @endforeach
                        </ul>
                        <a href="{{ route('register') }}" class="mt-7 inline-flex items-center gap-1.5 text-sm font-semibold text-indigo-600 hover:text-indigo-700">
                            Try it on your shop
                            @include('partials.icon', ['name' => 'arrow', 'class' => 'h-4 w-4'])
                        </a>
                    </div>

                    <div class="relative {{ $loop->odd ? '' : 'lg:order-1' }}">
                        <img decoding="async" src="{{ $row['photo'] }}" alt="{{ $row['alt'] }}" loading="lazy"
                             onerror="this.onerror=null;this.src='{{ $cafePhoto }}'"
                             class="aspect-[4/3] w-full rounded-2xl object-cover shadow-lift ring-1 ring-slate-900/10">
                        <div class="card absolute bottom-4 left-4 flex items-center gap-3 !rounded-xl px-4 py-3 shadow-lift">
                            <span class="grid h-9 w-9 place-items-center rounded-lg bg-indigo-50 text-indigo-600">
                                @include('partials.icon', ['name' => 'chart', 'class' => 'h-5 w-5'])
                            </span>
                            <span class="text-[12.5px] leading-tight">
                                <span class="block text-[16px] font-bold text-slate-900">{{ $row['stat'][0] }}</span>
                                <span class="block text-slate-500">{{ $row['stat'][1] }}</span>
                            </span>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        {{-- secondary features --}}
        <div class="mt-16 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach([
                ['store', 'Your own URL', 'Every business gets its own workspace like /tea-post-cafe, with data fully isolated from every other shop.'],
                ['users', 'CRM & loyalty', 'Customer history, loyalty points, birthday reminders and WhatsApp offers that bring people back.'],
                ['cube', 'Inventory & suppliers', 'Stock levels, low-stock alerts, purchase entries and supplier dues — no surprise shortages.'],
                ['qr', 'QR menu & storefront', 'A scannable menu for tables and a WhatsApp storefront so orders come to you directly.'],
                ['calendar', 'Staff & appointments', 'Roles for owner, manager and staff, plus salon appointments, packages and payroll.'],
                ['check', 'Safe & separate', 'Each tenant\'s data is walled off, with role-based access for your team.'],
            ] as [$icon, $title, $text])
                <div class="card p-5 transition hover:shadow-lift">
                    <span class="grid h-10 w-10 place-items-center rounded-lg bg-indigo-50 text-indigo-600">
                        @include('partials.icon', ['name' => $icon, 'class' => 'h-5 w-5'])
                    </span>
                    <h3 class="mt-3.5 text-[15.5px] font-bold text-slate-900">{{ $title }}</h3>
                    <p class="mt-1.5 text-sm leading-relaxed text-slate-500">{{ $text }}</p>
                </div>
            @endforeach
        </div>
    </div>
</section>

{{-- ===== how it works ===== --}}
<section class="bg-white">
    <div class="mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:py-20">
        <div class="mx-auto max-w-2xl text-center">
            <p class="text-[12.5px] font-semibold uppercase tracking-wider text-indigo-600">How it works</p>
            <h2 class="mt-2 text-3xl font-bold tracking-tight text-slate-900 sm:text-4xl">Live on your counter in three steps</h2>
        </div>

        <ol class="relative mt-12 grid gap-8 md:grid-cols-3 md:gap-6">
            <span class="absolute left-0 right-0 top-6 hidden border-t border-dashed border-slate-300 md:block" aria-hidden="true"></span>
            @foreach([
                ['users', 'Create your workspace', 'Sign up free, pick your business type and claim your URL — like /tea-post-cafe. No card, no installation.'],
                ['sparkles', 'Upload your menu photo', 'AI reads your menu or price list and adds products, categories and prices. Review, tweak, save.'],
                ['cart', 'Start billing', 'Open the POS, take your first bill, and watch sales, stock and customers update live on your dashboard.'],
            ] as [$icon, $title, $text])
                <li class="relative text-center md:px-4">
                    <span class="relative z-10 mx-auto grid h-12 w-12 place-items-center rounded-full bg-indigo-600 text-white ring-8 ring-white">
                        @include('partials.icon', ['name' => $icon, 'class' => 'h-6 w-6'])
                    </span>
                    <p class="mt-4 text-[12px] font-semibold uppercase tracking-wider text-slate-400">Step {{ $loop->iteration }}</p>
                    <h3 class="mt-1 text-lg font-bold text-slate-900">{{ $title }}</h3>
                    <p class="mx-auto mt-2 max-w-xs text-sm leading-relaxed text-slate-500">{{ $text }}</p>
                </li>
            @endforeach
        </ol>

        <div class="mt-12 flex flex-wrap justify-center gap-3">
            <a href="{{ route('register') }}" class="btn-primary !px-6 !py-3">Create Free Account</a>
            <form method="POST" action="{{ route('demo.login') }}">
                @csrf
                <button class="btn-secondary !px-6 !py-3">See the demo first</button>
            </form>
        </div>
    </div>
</section>

{{-- ===== modules ===== --}}
<section id="modules" class="scroll-mt-20 border-t border-slate-200 bg-slate-50">
    <div class="mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:py-20">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div class="max-w-xl">
                <p class="text-[12.5px] font-semibold uppercase tracking-wider text-indigo-600">Complete ERP</p>
                <h2 class="mt-2 text-3xl font-bold tracking-tight text-slate-900 sm:text-4xl">{{ $moduleTotal }} modules, all live</h2>
                <p class="mt-3 text-[15.5px] leading-relaxed text-slate-500">
                    POS, AI menu import, invoice designer, CRM, inventory, payroll, reports,
                    analytics and a WhatsApp storefront — {{ $moduleTotal }}/{{ $moduleTotal }} modules live,
                    nothing marked &ldquo;coming soon&rdquo;.
                </p>
            </div>
            <span class="badge-green badge !px-3 !py-1.5 !text-[12.5px]">
                <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                {{ $moduleTotal }}/{{ $moduleTotal }} live in production
            </span>
        </div>

        <div class="mt-10 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            @foreach($moduleGroups as $group => $modules)
                <div class="card overflow-hidden">
                    <div class="flex items-center justify-between border-b border-slate-100 bg-slate-50/70 px-5 py-3.5">
                        <h3 class="text-[14.5px] font-bold text-slate-900">{{ $group }}</h3>
                        <span class="badge-slate badge">{{ count($modules) }} modules</span>
                    </div>
                    <ul class="divide-y divide-slate-50 px-2 py-1.5">
                        @foreach($modules as $module)
                            <li class="flex items-center gap-2.5 rounded-md px-3 py-[7px] text-sm transition hover:bg-slate-50">
                                <span class="w-6 shrink-0 text-[11.5px] font-semibold tabular-nums text-slate-400">{{ $module['no'] }}</span>
                                <span class="min-w-0 flex-1 truncate font-medium text-slate-700">{{ $module['name'] }}</span>
                                @if($module['route'])
                                    <span class="badge-green badge shrink-0">Live</span>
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
<section id="demo" class="scroll-mt-20 bg-white">
    <div class="mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:py-20">
        <div class="mx-auto max-w-2xl text-center">
            <p class="text-[12.5px] font-semibold uppercase tracking-wider text-indigo-600">Live demo</p>
            <h2 class="mt-2 text-3xl font-bold tracking-tight text-slate-900 sm:text-4xl">Businesses already on JM Company</h2>
            <p class="mt-3 text-[15.5px] leading-relaxed text-slate-500">
                Real workspaces, real data. Open the one-click demo and bill something yourself.
            </p>
        </div>

        <div class="mx-auto mt-10 grid max-w-3xl grid-cols-1 gap-5 sm:grid-cols-2">
            @forelse($demoTenants as $tenant)
                <article class="card group min-w-0 overflow-hidden transition hover:-translate-y-0.5 hover:shadow-lift">
                    <div class="relative">
                        <img loading="lazy" decoding="async" src="{{ \App\Support\ProductImages::cover($tenant->business_type) }}"
                             alt="{{ $tenant->name }}" loading="lazy" class="h-36 w-full object-cover">
                        <span class="badge-green badge absolute left-3 top-3 bg-white/95">
                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>Live workspace
                        </span>
                    </div>
                    <div class="p-5">
                        <h3 class="truncate text-[16px] font-bold text-slate-900">{{ $tenant->name }}</h3>
                        <p class="mt-1 flex items-center gap-1.5 text-[13px] capitalize text-slate-500">
                            @include('partials.icon', ['name' => 'store', 'class' => 'h-4 w-4 text-slate-400'])
                            {{ $tenant->business_type }} · {{ $tenant->city ?? 'India' }}
                        </p>
                        <p class="mt-3 inline-flex max-w-full break-all rounded-md bg-slate-50 px-2 py-1 font-mono text-[12.5px] font-medium text-indigo-600 ring-1 ring-inset ring-slate-200">
                            /{{ $tenant->slug }}
                        </p>
                    </div>
                </article>
            @empty
                <p class="text-center text-slate-500 sm:col-span-2">Demo businesses loading...</p>
            @endforelse
        </div>

        <form method="POST" action="{{ route('demo.login') }}" class="mt-9 text-center">
            @csrf
            <button class="btn-primary !px-6 !py-3">
                @include('partials.icon', ['name' => 'store', 'class' => 'h-5 w-5'])
                Open the Tea Post Cafe demo
            </button>
            <p class="mt-3 text-[13px] text-slate-400">No signup needed · Tea Post Cafe: cafe@jmcompany.in / password · JM Salon: salon@jmcompany.in / password</p>
        </form>
    </div>
</section>


{{-- ===== trust: honest demo quotes, support, hardware, integrations ===== --}}
<section id="trust" class="scroll-mt-20 border-t border-slate-200 bg-slate-50">
 <div class="mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:py-20">
  <div class="mx-auto max-w-2xl text-center">
   <p class="text-[12.5px] font-semibold uppercase tracking-wider text-indigo-600">Trust & support</p>
   <h2 class="mt-2 text-3xl font-bold tracking-tight text-slate-900 sm:text-4xl">What working with JM Company looks like</h2>
   <p class="mt-3 text-[15.5px] text-slate-500">Demo businesses below are sample workspaces, labelled honestly — try them live instead of taking our word for it.</p>
  </div>
  <div class="mt-10 grid gap-5 md:grid-cols-3">
   @foreach([
    ['Tea Post Cafe','Demo cafe workspace · Morbi','Counter billing, tables and day-close in one screen. The demo shows a full day of bills, stock and reports.'],
    ['JM Salon','Demo salon workspace · Morbi','Services, stylist appointments, packages and memberships — customers book a slot, staff see the day calendar.'],
    ['JM Pharmacy','Demo pharmacy workspace · Morbi','Products, batches and expiry alerts with GST billing, so near-expiry stock is visible before it becomes a loss.'],
   ] as [$name,$meta,$quote])
   <article class="card min-w-0 p-6"><span class="badge-amber badge">Demo / sample</span>
    <p class="mt-4 leading-relaxed text-slate-600">“{{ $quote }}”</p>
    <p class="mt-4 font-bold text-slate-900">{{ $name }}</p><p class="text-sm text-slate-500">{{ $meta }}</p></article>
   @endforeach
  </div>
  <div class="mt-6 grid gap-5 md:grid-cols-2 lg:grid-cols-4">
   @foreach([
    ['Support hours & SLA','Mon–Sat, 9 AM–8 PM IST on WhatsApp and email. Growth: reply within 1 business day. Pro: priority support, same business day.'],
    ['Hardware compatibility','Works in any modern browser on phone, tablet or computer. 80mm thermal printers, A4 GST invoice printing, barcode scanners and cash drawers via standard print flow.'],
    ['Onboarding & migration','Free setup help: import menu/products from photo, PDF or Excel, bring customers and opening stock, train counter staff on a demo call.'],
    ['Integrations','WhatsApp order/booking links, QR menu and storefront, UPI/cash/card recording, CSV/Excel export for Tally/CA, Gemini AI menu import. Aggregator and payment-gateway integrations are on the roadmap, not claimed live.'],
   ] as [$title,$text])
   <article class="card min-w-0 p-5"><h3 class="font-bold text-slate-900">{{ $title }}</h3><p class="mt-2 text-sm leading-relaxed text-slate-500">{{ $text }}</p></article>
   @endforeach
  </div>
 </div>
</section>

{{-- ===== pricing ===== --}}
<section id="pricing" class="scroll-mt-20 border-t border-slate-200 bg-slate-50">
    <div class="mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:py-20">
        <div class="mx-auto max-w-2xl text-center">
            <p class="text-[12.5px] font-semibold uppercase tracking-wider text-indigo-600">Pricing</p>
            <h2 class="mt-2 text-3xl font-bold tracking-tight text-slate-900 sm:text-4xl">Simple pricing, starts free</h2>
            <p class="mt-3 text-[15.5px] leading-relaxed text-slate-500">
                Every plan includes your own URL, billing POS and GST invoices.
                Upgrade only when your shop outgrows the free plan.
            </p>
        </div>

        <div class="mx-auto mt-11 grid max-w-5xl items-stretch gap-5 md:grid-cols-3">
            @foreach($plans as $plan)
                <div class="card relative flex flex-col p-6 {{ $plan->slug === 'growth' ? 'shadow-lift ring-2 ring-indigo-600' : '' }}">
                    @if($plan->slug === 'growth')
                        <span class="badge absolute -top-3 left-6 bg-indigo-600 !px-3 !py-1 !text-[11.5px] uppercase tracking-wide text-white ring-indigo-600">Most popular</span>
                    @endif
                    <h3 class="text-[17px] font-bold text-slate-900">{{ $plan->name }}</h3>
                    <p class="mt-3 flex items-baseline gap-1.5">
                        <span class="text-4xl font-bold tracking-tight text-slate-900">₹{{ number_format($plan->price) }}</span>
                        <span class="text-sm font-medium text-slate-500">/month</span>
                    </p>
                    <p class="mt-1.5 text-[13px] text-slate-500">
                        {{ $plan->price > 0 ? '14-day free trial included' : 'Free forever, no card needed' }}
                    </p>

                    <ul class="mt-6 flex-1 space-y-2.5 border-t border-slate-100 pt-5 text-sm text-slate-600">
                        @foreach($plan->features ?? [] as $feature)
                            <li class="flex items-start gap-2.5">
                                @include('partials.icon', ['name' => 'check', 'class' => 'mt-0.5 h-[18px] w-[18px] shrink-0 text-emerald-600'])
                                {{ $feature }}
                            </li>
                        @endforeach
                        <li class="flex items-start gap-2.5">
                            @include('partials.icon', ['name' => 'check', 'class' => 'mt-0.5 h-[18px] w-[18px] shrink-0 text-emerald-600'])
                            {{ $plan->max_users }} users · {{ number_format($plan->max_products) }} products
                        </li>
                    </ul>

                    <a href="{{ route('register') }}"
                       class="{{ $plan->slug === 'growth' ? 'btn-primary' : 'btn-secondary' }} mt-7 w-full !py-2.5">
                        Start with {{ $plan->name }}
                    </a>
                </div>
            @endforeach
        </div>

        <div class="mx-auto mt-8 max-w-5xl rounded-2xl bg-white p-5 text-sm leading-relaxed text-slate-600 ring-1 ring-slate-200">
            <b class="text-slate-900">Pricing clarity:</b> price is per business workspace per month, not per bill.
            Free includes 2 users and 100 products for 1 outlet. Growth includes 10 users and 1,000 products.
            Pro includes 50 users, 10,000 products and multi-outlet support. No card for trial; after 14 days you may stay
            on Free and your data remains. Setup help, menu/product import and staff training demo are included;
            custom migration from another software is quoted before work starts. Change or cancel anytime from Settings.
        </div>
    </div>
</section>

{{-- ===== FAQ ===== --}}
<section id="faq" class="scroll-mt-20 bg-white">
    <div class="mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:py-20">
        <div class="grid gap-10 lg:grid-cols-[1fr_1.6fr] lg:gap-16">
            <div>
                <p class="text-[12.5px] font-semibold uppercase tracking-wider text-indigo-600">FAQ</p>
                <h2 class="mt-2 text-3xl font-bold tracking-tight text-slate-900">Questions shop owners ask</h2>
                <p class="mt-3 max-w-sm text-[15px] leading-relaxed text-slate-500">
                    Still unsure? Open the live demo and try billing, menu import and
                    reports with real demo data before you sign up.
                </p>
                <form method="POST" action="{{ route('demo.login') }}" class="mt-6">
                    @csrf
                    <button class="btn-secondary">
                        @include('partials.icon', ['name' => 'store', 'class' => 'h-4 w-4 text-indigo-600'])
                        Try the live demo
                    </button>
                </form>
            </div>

            <div class="divide-y divide-slate-200 border-y border-slate-200" x-data="{ open: 0 }">
                @foreach([
                    ['Do I need a computer, or does it work on my phone?',
                     'Both. JM Company runs in the browser on any phone, tablet or computer — billing at the counter, reports at home. Nothing to install, and your data is backed up online.'],
                    ['How does the AI menu import work?',
                     'Upload a clear photo or PDF of your existing menu or price list. AI reads the items, categories and prices and creates them in your workspace. You review the list, fix anything, and save — most shops are ready to bill in about two minutes.'],
                    ['Is GST billing included?',
                     'Yes. Every plan includes GST-format invoices, a designer to match your logo and colours, thermal receipt printing, and a GST report ready for your CA at month-end.'],
                    ['What does my own URL mean?',
                     'Your shop gets a dedicated workspace address like /tea-post-cafe. Your products, customers and bills live there, fully separate from every other business on the platform, with role-based access for your staff.'],
                    ['Can my staff use it too?',
                     'Yes — invite your team with owner, manager or staff roles, so the counter staff can bill without seeing your reports. User limits depend on your plan.'],
                    ['What happens after the free trial?',
                     'You start on the free plan with a 14-day Growth trial, no card needed. When the trial ends you can stay on free or upgrade from Settings — your data stays exactly where it is either way.'],
                ] as [$question, $answer])
                    <div>
                        <button type="button" @click="open = open === {{ $loop->index }} ? -1 : {{ $loop->index }}"
                                class="flex w-full items-center justify-between gap-4 py-5 text-left">
                            <span class="text-[15.5px] font-semibold text-slate-900">{{ $question }}</span>
                            <span class="grid h-7 w-7 shrink-0 place-items-center rounded-full bg-slate-100 text-slate-500 transition-transform duration-200"
                                  :class="open === {{ $loop->index }} ? 'rotate-180 bg-indigo-50 text-indigo-600' : ''">
                                @include('partials.icon', ['name' => 'chevron', 'class' => 'h-4 w-4'])
                            </span>
                        </button>
                        <div x-show="open === {{ $loop->index }}" x-cloak>
                            <p class="max-w-2xl pb-5 text-[14.5px] leading-relaxed text-slate-500">{{ $answer }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</section>

{{-- ===== CTA ===== --}}
<section class="bg-white pb-16 sm:pb-20">
    <div class="mx-auto max-w-7xl px-4 sm:px-6">
        <div class="overflow-hidden rounded-2xl bg-slate-900 shadow-lift">
            <div class="grid items-center lg:grid-cols-[1.4fr_1fr]">
                <div class="p-8 sm:p-12">
                    <h2 class="text-3xl font-bold leading-tight tracking-tight text-white sm:text-4xl">
                        Open your shop on JM Company today.
                    </h2>
                    <p class="mt-3 max-w-lg text-[15.5px] leading-relaxed text-slate-300">
                        Free plan, your own URL, AI menu import and {{ $moduleTotal }} live modules.
                        Two minutes from now, your counter could be billing on it.
                    </p>
                    <div class="mt-8 flex flex-wrap gap-3">
                        <a href="{{ route('register') }}" class="btn-primary !px-6 !py-3 !text-[15px]">
                            Create Free Account
                            @include('partials.icon', ['name' => 'arrow', 'class' => 'h-4 w-4'])
                        </a>
                        <form method="POST" action="{{ route('demo.login') }}">
                            @csrf
                            <button class="inline-flex items-center justify-center gap-2 rounded-lg bg-white/10 px-6 py-3 text-[15px] font-semibold text-white ring-1 ring-inset ring-white/25 transition hover:bg-white/15">
                                @include('partials.icon', ['name' => 'store', 'class' => 'h-5 w-5'])
                                Try Live Demo
                            </button>
                        </form>
                    </div>
                    <p class="mt-4 text-[13px] text-slate-400">No card needed · 14-day Growth trial · Demo: cafe@jmcompany.in</p>
                </div>
                <img decoding="async" src="{{ $cafePhoto }}" alt="Cafe ready to open" loading="lazy"
                     class="hidden h-full min-h-[320px] w-full object-cover lg:block">
            </div>
        </div>
    </div>
</section>


{{-- ===== demo request / lead form ===== --}}
<section id="demo-request" class="scroll-mt-20 border-t border-slate-200 bg-slate-50">
    <div class="mx-auto grid max-w-7xl gap-10 px-4 py-16 sm:px-6 lg:grid-cols-2 lg:py-20">
        <div>
            <p class="text-[12.5px] font-semibold uppercase tracking-wider text-indigo-600">Free demo</p>
            <h2 class="mt-2 text-3xl font-bold tracking-tight text-slate-900">Book a free demo call</h2>
            <p class="mt-3 max-w-md text-[15px] leading-relaxed text-slate-500">
                Tell us about your shop and we will call you, show the billing screen live,
                and set up your workspace with your own menu or price list.
            </p>
        </div>
        <form method="POST" action="{{ route('demo.request') }}" class="card grid gap-3 p-6 sm:grid-cols-2">
            @csrf
            <input type="text" name="website" class="hidden" tabindex="-1" autocomplete="off">
            <input name="name" required maxlength="80" placeholder="Your name *" class="input">
            <input name="phone" required maxlength="20" placeholder="Mobile number *" class="input">
            <input name="business_name" maxlength="120" placeholder="Business name" class="input">
            <input name="email" type="email" maxlength="120" placeholder="Email (optional)" class="input">
            <select name="business_type" class="input">
                <option value="">Business type</option>
                @foreach(['bakery','cafe','restaurant','salon','kirana','pharmacy','other'] as $t)
                    <option value="{{ $t }}">{{ ucfirst($t) }}</option>
                @endforeach
            </select>
            <input name="city" maxlength="80" placeholder="City" class="input">
            <textarea name="message" rows="3" maxlength="1000" placeholder="What do you need? (optional)" class="input sm:col-span-2"></textarea>
            <button class="btn-primary sm:col-span-2">Request Free Demo</button>
        </form>
    </div>
</section>

{{-- ===== footer ===== --}}
<footer class="bg-slate-950 text-slate-400">
    <div class="mx-auto max-w-7xl px-4 py-14 sm:px-6">
        <div class="grid gap-10 md:grid-cols-2 lg:grid-cols-[1.5fr_1fr_1fr_1fr]">
            <div>
                <a href="{{ route('landing') }}" class="flex items-center gap-2.5">
                    <img loading="lazy" decoding="async" src="{{ asset('images/logo-mark.png') }}" class="h-9 w-12 rounded-lg object-contain bg-white p-0.5 lg:hidden" alt="JM">
                    <img loading="lazy" decoding="async" src="{{ asset('images/logo.webp') }}" class="hidden h-14 w-24 rounded-lg object-contain bg-white lg:block" alt="JM Company">
                    <span class="text-[17px] font-bold tracking-tight text-white">JM Company</span>
                </a>
                <p class="mt-4 max-w-xs text-sm leading-relaxed">
                    Smart business ERP for bakery, cafe, restaurant, salon, kirana and
                    pharmacy — billing, inventory, CRM and GST reports in one dashboard.
                </p>
                <p class="mt-4 flex items-center gap-1.5 text-[13px]">
                    @include('partials.icon', ['name' => 'pin', 'class' => 'h-4 w-4 text-slate-500'])
                    Made in Morbi, Gujarat, India
                </p>
            </div>

            <nav aria-label="Product">
                <h3 class="text-[13px] font-semibold uppercase tracking-wider text-slate-200">Product</h3>
                <ul class="mt-4 space-y-2.5 text-sm">
                    @foreach([['#features', 'Features'], ['#modules', $moduleTotal . ' Modules'], ['#demo', 'Live Demo'], ['#trust', 'Trust'], ['#pricing', 'Pricing'], ['#faq', 'FAQ']] as [$href, $label])
                        <li><a href="{{ $href }}" class="transition hover:text-white">{{ $label }}</a></li>
                    @endforeach
                </ul>
            </nav>

            <nav aria-label="Business types">
                <h3 class="text-[13px] font-semibold uppercase tracking-wider text-slate-200">For your shop</h3>
                <ul class="mt-4 space-y-2.5 text-sm">
                    @foreach(['Bakery', 'Cafe', 'Restaurant', 'Salon', 'Kirana / Grocery', 'Pharmacy'] as $type)
                        <li><a href="{{ route('register') }}" class="transition hover:text-white">{{ $type }}</a></li>
                    @endforeach
                </ul>
            </nav>

            <nav aria-label="Account">
                <h3 class="text-[13px] font-semibold uppercase tracking-wider text-slate-200">Account</h3>
                <ul class="mt-4 space-y-2.5 text-sm">
                    <li><a href="{{ route('register') }}" class="transition hover:text-white">Create free account</a></li>
                    <li><a href="{{ route('login') }}" class="transition hover:text-white">Login</a></li>
                    <li>
                        <form method="POST" action="{{ route('demo.login') }}">
                            @csrf
                            <button class="transition hover:text-white">One-click demo</button>
                        </form>
                    </li>
                </ul>
                <p class="mt-5 rounded-lg bg-white/5 px-3 py-2.5 text-[12.5px] leading-relaxed ring-1 ring-inset ring-white/10">
                    Demo login<br>
                    <span class="font-medium text-slate-200">cafe@jmcompany.in / password</span>
                </p>
            </nav>
        </div>

        <div class="mt-12 flex flex-col items-center justify-between gap-3 border-t border-white/10 pt-6 text-[13px] sm:flex-row">
            <p>© {{ now()->year }} JM Company. All rights reserved.</p>
            <p>{{ $moduleTotal }} modules · Multi-tenant ERP · GST-ready</p>
        </div>
    </div>
</footer>
@endsection
