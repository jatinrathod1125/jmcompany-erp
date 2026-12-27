@extends('layouts.app')
@section('title', 'Create Account')
@section('content')
<div class="min-h-screen grid lg:grid-cols-[1.05fr_1fr] bg-white">

    {{-- ===== left: photo panel ===== --}}
    <aside class="relative hidden lg:block overflow-hidden bg-slate-900">
        <img src="{{ \App\Support\ProductImages::cover('cafe') }}" alt="Cafe interior"
             class="absolute inset-0 h-full w-full object-cover">
        <div class="absolute inset-0 bg-slate-950/55"></div>

        <div class="relative flex h-full flex-col justify-between p-10 xl:p-12 text-white">
            <a href="{{ route('landing') }}" class="flex items-center gap-3 w-fit">
                <img src="{{ asset('images/logo-mark.png') }}" class="h-10 w-10 rounded-lg object-contain bg-white p-0.5 ring-1 ring-white/30" alt="JM Company">
                <span class="text-[17px] font-bold tracking-tight">JM Company</span>
                <span class="badge bg-white/10 text-slate-200 ring-white/20">Smart Business ERP</span>
            </a>

            <div class="max-w-lg">
                <h1 class="text-4xl font-bold leading-[1.12] tracking-tight">Your shop gets its<br>own smart ERP.</h1>
                <p class="mt-4 text-[15px] leading-relaxed text-slate-300">
                    Create your workspace, upload a photo of your menu, and start billing
                    in minutes — no card, no installation.
                </p>

                <ul class="mt-8 space-y-3.5 text-[14.5px] text-slate-100">
                    @foreach([
                        'Your own URL, like /my-bakery, with fully isolated data',
                        'AI menu import — photo or PDF becomes your product list',
                        'Invoice designer with GST billing and thermal receipts',
                        'Free plan to start, 14-day Growth trial included',
                    ] as $point)
                        <li class="flex items-start gap-3">
                            <span class="mt-0.5 grid h-5 w-5 shrink-0 place-items-center rounded-full bg-indigo-600">
                                @include('partials.icon', ['name' => 'check', 'class' => 'h-3.5 w-3.5'])
                            </span>
                            {{ $point }}
                        </li>
                    @endforeach
                </ul>

                <dl class="mt-9 grid grid-cols-3 divide-x divide-white/15 border-t border-white/15 pt-6">
                    <div class="pr-4">
                        <dt class="text-[12px] font-medium text-slate-400">Modules live</dt>
                        <dd class="mt-0.5 text-xl font-bold">65</dd>
                    </div>
                    <div class="px-4">
                        <dt class="text-[12px] font-medium text-slate-400">Business types</dt>
                        <dd class="mt-0.5 text-xl font-bold">6</dd>
                    </div>
                    <div class="pl-4">
                        <dt class="text-[12px] font-medium text-slate-400">Setup time</dt>
                        <dd class="mt-0.5 text-xl font-bold">2 min</dd>
                    </div>
                </dl>
            </div>

            <p class="text-[13px] text-slate-400">Setup takes less than 2 minutes · Made in Morbi, Gujarat</p>
        </div>
    </aside>

    {{-- ===== right: form ===== --}}
    <main class="flex items-center justify-center px-5 py-10 sm:px-10">
        <div class="w-full max-w-[440px]">
            <a href="{{ route('landing') }}" class="mb-8 flex items-center gap-2.5 lg:hidden">
                <img src="{{ asset('images/logo-mark.png') }}" class="h-10 w-10 rounded-lg object-contain bg-white p-0.5" alt="JM Company">
                <span class="text-[17px] font-bold tracking-tight text-slate-900">JM Company</span>
            </a>

            <h2 class="text-[26px] font-bold tracking-tight text-slate-900">Create your workspace</h2>
            <p class="mt-1.5 text-sm text-slate-500">
                Already registered?
                <a href="{{ route('login') }}" class="font-semibold text-indigo-600 hover:text-indigo-700">Login</a>
            </p>

            <form method="POST" action="{{ route('register') }}" class="mt-8 space-y-4"
                  x-data="{ slug: '{{ old('slug') }}' }">
                @csrf
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="label" for="name">Your name</label>
                        <input id="name" name="name" value="{{ old('name') }}" required autofocus
                               autocomplete="name" class="input !py-2.5" placeholder="Jatin Rathod">
                        @error('name') <p class="mt-1.5 text-[13px] text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="label" for="business_name">Business name</label>
                        <input id="business_name" name="business_name" value="{{ old('business_name') }}" required
                               autocomplete="organization" class="input !py-2.5" placeholder="Tea Post Cafe">
                        @error('business_name') <p class="mt-1.5 text-[13px] text-rose-600">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div>
                    <label class="label" for="business_type">Business type</label>
                    <select id="business_type" name="business_type" class="input !py-2.5" required>
                        @foreach(['bakery' => 'Bakery', 'cafe' => 'Cafe', 'restaurant' => 'Restaurant',
                                  'salon' => 'Salon', 'kirana' => 'Kirana / Grocery', 'pharmacy' => 'Pharmacy'] as $value => $label)
                            <option value="{{ $value }}" @selected(old('business_type') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('business_type') <p class="mt-1.5 text-[13px] text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="label" for="slug">Your URL</label>
                    <div class="flex items-center overflow-hidden rounded-lg bg-white shadow-sm ring-1 ring-inset ring-slate-300 focus-within:ring-2 focus-within:ring-inset focus-within:ring-indigo-600">
                        <span class="shrink-0 bg-slate-50 py-2.5 pl-3 pr-1 font-mono text-[13px] text-slate-400">jmcompany/</span>
                        <input id="slug" name="slug" x-model="slug" required pattern="[a-z0-9\-]+"
                               class="min-w-0 flex-1 px-1 py-2.5 font-mono text-sm text-slate-900 outline-none placeholder:text-slate-400"
                               placeholder="tea-post-cafe">
                    </div>
                    <p class="mt-1.5 text-[12.5px] text-slate-400">
                        Small letters, numbers and dash only. Your workspace will open at
                        <span class="font-mono font-medium text-indigo-600">/<span x-text="slug || 'your-shop'"></span></span>
                    </p>
                    @error('slug') <p class="mt-1.5 text-[13px] text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="label" for="email">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required
                           autocomplete="email" class="input !py-2.5" placeholder="you@business.in">
                    @error('email') <p class="mt-1.5 text-[13px] text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="label" for="password">Password</label>
                        <input id="password" name="password" type="password" required
                               autocomplete="new-password" class="input !py-2.5" placeholder="Min 6 characters">
                        @error('password') <p class="mt-1.5 text-[13px] text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="label" for="password_confirmation">Confirm password</label>
                        <input id="password_confirmation" name="password_confirmation" type="password" required
                               autocomplete="new-password" class="input !py-2.5" placeholder="Repeat password">
                    </div>
                </div>

                <button class="btn-primary w-full !py-2.5">
                    Create Workspace
                    @include('partials.icon', ['name' => 'arrow', 'class' => 'h-4 w-4'])
                </button>
                <p class="text-center text-[12.5px] text-slate-400">Free plan · No card needed · Cancel anytime</p>
            </form>
        </div>
    </main>
</div>
@endsection
