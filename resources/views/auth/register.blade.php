@extends('layouts.app')
@section('title', 'Create Account')
@section('content')
<div class="min-h-screen grid lg:grid-cols-2">
    <div class="hidden lg:flex flex-col justify-between text-white p-12"
         style="background: radial-gradient(700px 420px at 80% 0%, rgba(6,182,212,.5), transparent 60%), linear-gradient(150deg,#0f172a,#312e81 65%,#155e75)">
        <a href="{{ route('landing') }}" class="flex items-center gap-3 font-extrabold text-lg">
            <img src="{{ asset('images/logo.webp') }}" class="h-11 w-11 rounded-xl object-cover" alt=""> JM Company
        </a>
        <div>
            <h1 class="text-4xl font-extrabold leading-tight">Your shop gets its<br>own smart ERP.</h1>
            <ul class="mt-6 space-y-3 text-slate-200">
                <li>✓ &nbsp;Your own URL like <span class="font-mono text-cyan-300">/my-bakery</span></li>
                <li>✓ &nbsp;AI menu photo import</li>
                <li>✓ &nbsp;Invoice designer + GST billing</li>
                <li>✓ &nbsp;Free plan, no card needed</li>
            </ul>
        </div>
        <p class="text-sm text-slate-400">Setup takes less than 2 minutes.</p>
    </div>

    <div class="flex items-center justify-center p-6 py-10">
        <div class="w-full max-w-md">
            <h2 class="text-3xl font-extrabold">Create your workspace</h2>
            <p class="text-slate-500 mt-1">Already registered? <a href="{{ route('login') }}" class="font-semibold text-indigo-600">Login</a></p>

            <form method="POST" action="{{ route('register') }}" class="mt-8 space-y-4" x-data="{ slug: '{{ old('slug') }}' }">
                @csrf
                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label class="label">Your name</label>
                        <input name="name" value="{{ old('name') }}" required class="input" placeholder="Jatin Rathod">
                        @error('name') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="label">Business name</label>
                        <input name="business_name" value="{{ old('business_name') }}" required class="input" placeholder="Sweet Bakery">
                        @error('business_name') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>
                <div>
                    <label class="label">Business type</label>
                    <select name="business_type" class="input" required>
                        @foreach(['bakery' => 'Bakery', 'cafe' => 'Cafe', 'restaurant' => 'Restaurant',
                                  'salon' => 'Salon', 'kirana' => 'Kirana / Grocery', 'pharmacy' => 'Pharmacy'] as $value => $label)
                            <option value="{{ $value }}" @selected(old('business_type') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label">Your URL</label>
                    <div class="flex items-center rounded-xl border border-slate-200 bg-white shadow-sm overflow-hidden focus-within:ring-2 focus-within:ring-indigo-200">
                        <span class="pl-4 text-slate-400 text-sm font-mono">jmcompany/</span>
                        <input name="slug" x-model="slug" required pattern="[a-z0-9\-]+"
                               class="flex-1 px-1 py-2.5 outline-none font-mono text-sm" placeholder="sweet-bakery">
                    </div>
                    <p class="text-xs text-slate-400 mt-1">Small letters, numbers and dash only.</p>
                    @error('slug') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="label">Email</label>
                    <input name="email" type="email" value="{{ old('email') }}" required class="input" placeholder="you@business.in">
                    @error('email') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label class="label">Password</label>
                        <input name="password" type="password" required class="input" placeholder="Min 6 characters">
                        @error('password') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="label">Confirm password</label>
                        <input name="password_confirmation" type="password" required class="input">
                    </div>
                </div>
                <button class="btn-primary w-full !py-3">Create Workspace →</button>
            </form>
        </div>
    </div>
</div>
@endsection
