@extends('layouts.app')
@section('title', 'Reset Password')
@section('content')
<div class="min-h-screen grid lg:grid-cols-[1.05fr_1fr] bg-white">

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
                <h1 class="text-4xl font-bold leading-[1.12] tracking-tight">Set a new<br>password.</h1>
                <p class="mt-4 text-[15px] leading-relaxed text-slate-300">
                    Choose a password you do not use anywhere else. This reset
                    link works only once.
                </p>
            </div>
            <p class="text-[13px] text-slate-400">Multi-tenant ERP · Made in Morbi, Gujarat</p>
        </div>
    </aside>

    <main class="flex items-center justify-center px-5 py-10 sm:px-10">
        <div class="w-full max-w-[400px]">
            <a href="{{ route('landing') }}" class="mb-8 flex items-center gap-2.5 lg:hidden">
                <img src="{{ asset('images/logo-mark.png') }}" class="h-10 w-10 rounded-lg object-contain bg-white p-0.5" alt="JM Company">
                <span class="text-[17px] font-bold tracking-tight text-slate-900">JM Company</span>
            </a>

            <h2 class="text-[26px] font-bold tracking-tight text-slate-900">Reset your password</h2>
            <p class="mt-1.5 text-sm text-slate-500">
                Link expired?
                <a href="{{ route('password.request') }}" class="font-semibold text-indigo-600 hover:text-indigo-700">Request a new one</a>
            </p>

            <form method="POST" action="{{ route('password.update') }}" class="mt-8 space-y-5">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">
                <div>
                    <label class="label" for="email">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email', $email) }}" required
                           autocomplete="email" class="input !py-2.5" placeholder="you@business.in">
                    @error('email') <p class="mt-1.5 text-[13px] text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="label" for="password">New password</label>
                    <input id="password" name="password" type="password" required autofocus
                           autocomplete="new-password" class="input !py-2.5" placeholder="Min 6 characters">
                    @error('password') <p class="mt-1.5 text-[13px] text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="label" for="password_confirmation">Confirm new password</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" required
                           autocomplete="new-password" class="input !py-2.5" placeholder="Repeat password">
                </div>
                <button class="btn-primary w-full !py-2.5">
                    Set new password
                    @include('partials.icon', ['name' => 'arrow', 'class' => 'h-4 w-4'])
                </button>
            </form>
        </div>
    </main>
</div>
@endsection
