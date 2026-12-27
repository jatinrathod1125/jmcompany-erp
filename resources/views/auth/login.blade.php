@extends('layouts.app')
@section('title', 'Login')
@section('content')
<div class="min-h-screen grid lg:grid-cols-[1.05fr_1fr] bg-white">

    {{-- ===== left: photo panel ===== --}}
    <aside class="relative hidden lg:block overflow-hidden bg-slate-900">
        <img src="{{ \App\Support\ProductImages::cover('cafe') }}" alt="Cafe counter"
             class="absolute inset-0 h-full w-full object-cover">
        <div class="absolute inset-0 bg-slate-950/55"></div>

        <div class="relative flex h-full flex-col justify-between p-10 xl:p-12 text-white">
            <a href="{{ route('landing') }}" class="flex items-center gap-3 w-fit">
                <img src="{{ asset('images/logo-mark.png') }}" class="h-10 w-10 rounded-lg object-contain bg-white p-0.5 ring-1 ring-white/30" alt="JM Company">
                <span class="text-[17px] font-bold tracking-tight">JM Company</span>
                <span class="badge bg-white/10 text-slate-200 ring-white/20">Smart Business ERP</span>
            </a>

            <div class="max-w-lg">
                <h1 class="text-4xl font-bold leading-[1.12] tracking-tight">Welcome back to<br>your business.</h1>
                <p class="mt-4 text-[15px] leading-relaxed text-slate-300">
                    Billing, menu, customers and stock — everything from your counter,
                    waiting in one workspace.
                </p>

                <figure class="mt-8 rounded-xl bg-white/10 p-5 ring-1 ring-white/15 backdrop-blur">
                    <blockquote class="text-[15px] leading-relaxed text-slate-100">
                        &ldquo;Counter billing, day-close and GST reports used to take our
                        evenings. Now the whole shop runs from one login.&rdquo;
                    </blockquote>
                    <figcaption class="mt-3 flex items-center gap-2.5 text-[13px] text-slate-300">
                        <span class="flex text-amber-400">
                            @for($i = 0; $i < 5; $i++)
                                @include('partials.icon', ['name' => 'star', 'class' => 'h-3.5 w-3.5 fill-current'])
                            @endfor
                        </span>
                        Bakery owner, Morbi
                    </figcaption>
                </figure>

                <dl class="mt-8 grid grid-cols-3 divide-x divide-white/15 border-t border-white/15 pt-6">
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

            <p class="text-[13px] text-slate-400">Multi-tenant ERP · Made in Morbi, Gujarat</p>
        </div>
    </aside>

    {{-- ===== right: form ===== --}}
    <main class="flex items-center justify-center px-5 py-10 sm:px-10">
        <div class="w-full max-w-[400px]">
            <a href="{{ route('landing') }}" class="mb-8 flex items-center gap-2.5 lg:hidden">
                <img src="{{ asset('images/logo-mark.png') }}" class="h-10 w-10 rounded-lg object-contain bg-white p-0.5" alt="JM Company">
                <span class="text-[17px] font-bold tracking-tight text-slate-900">JM Company</span>
            </a>

            <h2 class="text-[26px] font-bold tracking-tight text-slate-900">Login to your workspace</h2>
            <p class="mt-1.5 text-sm text-slate-500">
                New here?
                <a href="{{ route('register') }}" class="font-semibold text-indigo-600 hover:text-indigo-700">Create a free account</a>
            </p>

            <form method="POST" action="{{ route('login') }}" class="mt-8 space-y-5">
                @csrf
                <div>
                    <label class="label" for="email">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus
                           autocomplete="email" class="input !py-2.5" placeholder="you@business.in">
                    @error('email') <p class="mt-1.5 text-[13px] text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="label" for="password">Password</label>
                    <input id="password" name="password" type="password" required
                           autocomplete="current-password" class="input !py-2.5" placeholder="Enter your password">
                    @error('password') <p class="mt-1.5 text-[13px] text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div class="flex items-center justify-between gap-3">
                    <label class="flex cursor-pointer items-center gap-2 text-sm text-slate-600">
                        <input type="checkbox" name="remember"
                               class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-600">
                        Remember me
                    </label>
                    <a href="{{ route('password.request') }}" class="text-sm font-semibold text-indigo-600 hover:text-indigo-700">Forgot password?</a>
                </div>
                <button class="btn-primary w-full !py-2.5">
                    Login to Dashboard
                    @include('partials.icon', ['name' => 'arrow', 'class' => 'h-4 w-4'])
                </button>
            </form>

            <div class="my-6 flex items-center gap-3 text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                <span class="h-px flex-1 bg-slate-200"></span>Or try it first<span class="h-px flex-1 bg-slate-200"></span>
            </div>

            <form method="POST" action="{{ route('demo.login') }}">
                @csrf
                <button class="btn-secondary w-full !py-2.5">
                    @include('partials.icon', ['name' => 'store', 'class' => 'h-4 w-4 text-indigo-600'])
                    One-click Demo — Tea Post Cafe
                </button>
            </form>

            <p class="mt-6 rounded-lg bg-slate-50 px-3.5 py-2.5 text-center text-[12.5px] leading-relaxed text-slate-500 ring-1 ring-inset ring-slate-200">
                Demo cafe: <span class="font-medium text-slate-700">cafe@jmcompany.in / password</span><br>
                Demo salon: <span class="font-medium text-slate-700">salon@jmcompany.in / password</span><br>
                Admin: <span class="font-medium text-slate-700">admin@jmcompany.in / password</span>
            </p>
        </div>
    </main>
</div>
@endsection
