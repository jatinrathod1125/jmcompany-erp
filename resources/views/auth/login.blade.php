@extends('layouts.app')
@section('title', 'Login')
@section('content')
<div class="min-h-screen grid lg:grid-cols-2">
    <div class="hidden lg:flex flex-col justify-between text-white p-12"
         style="background: radial-gradient(700px 420px at 80% 0%, rgba(6,182,212,.5), transparent 60%), linear-gradient(150deg,#0f172a,#312e81 65%,#155e75)">
        <a href="{{ route('landing') }}" class="flex items-center gap-3 font-extrabold text-lg">
            <img src="{{ asset('images/logo.webp') }}" class="h-11 w-11 rounded-xl object-cover" alt=""> JM Company
        </a>
        <div>
            <h1 class="text-4xl font-extrabold leading-tight">Welcome back to<br>your business.</h1>
            <p class="mt-4 text-slate-300">Billing, menu, customers, stock — everything waiting in your workspace.</p>
        </div>
        <p class="text-sm text-slate-400">65 modules · Multi-tenant ERP · Made in India</p>
    </div>

    <div class="flex items-center justify-center p-6">
        <div class="w-full max-w-md">
            <img src="{{ asset('images/logo.webp') }}" class="lg:hidden h-14 w-14 rounded-2xl object-cover mb-4" alt="">
            <h2 class="text-3xl font-extrabold">Login</h2>
            <p class="text-slate-500 mt-1">New here? <a href="{{ route('register') }}" class="font-semibold text-indigo-600">Create free account</a></p>

            <form method="POST" action="{{ route('login') }}" class="mt-8 space-y-5">
                @csrf
                <div>
                    <label class="label" for="email">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus
                           class="input" placeholder="you@business.in">
                    @error('email') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="label" for="password">Password</label>
                    <input id="password" name="password" type="password" required class="input" placeholder="••••••••">
                </div>
                <label class="flex items-center gap-2 text-sm text-slate-600">
                    <input type="checkbox" name="remember" class="rounded border-slate-300 text-indigo-600"> Remember me
                </label>
                <button class="btn-primary w-full !py-3">Login to Dashboard</button>
            </form>

            <div class="flex items-center gap-3 my-6 text-xs font-bold text-slate-400">
                <span class="flex-1 h-px bg-slate-200"></span>OR<span class="flex-1 h-px bg-slate-200"></span>
            </div>
            <form method="POST" action="{{ route('demo.login') }}">
                @csrf
                <button class="btn-ghost w-full !py-3">▶ One-click Demo (Sweet Bakery)</button>
            </form>
            <p class="mt-4 text-center text-xs text-slate-400">
                Demo: demo@jmcompany.in / password · Admin: admin@jmcompany.in / password
            </p>
        </div>
    </div>
</div>
@endsection
