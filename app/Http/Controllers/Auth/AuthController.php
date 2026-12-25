<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterRequest;
use App\Models\Plan;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AuthController extends Controller
{
    public function showRegister()
    {
        return view('auth.register');
    }

    public function register(RegisterRequest $request)
    {
        $data = $request->validated();

        // tenant + owner user are created together, or not at all
        $user = DB::transaction(function () use ($data) {
            $tenant = Tenant::create([
                'plan_id' => Plan::where('slug', 'free')->value('id'),
                'name' => $data['business_name'],
                'slug' => strtolower($data['slug']),
                'business_type' => $data['business_type'],
                'email' => $data['email'],
                'trial_ends_at' => now()->addDays(14),
            ]);

            return User::create([
                'tenant_id' => $tenant->id,
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'], // hashed by model cast
                'role' => 'owner',
            ]);
        });

        Auth::login($user);
        $request->session()->regenerate();
        $user->tenant->logActivity('signup', 'Business account created');

        return redirect()->route('tenant.setup', $user->tenant)
            ->with('success', 'Welcome to JM Company! Let us set up your business.');
    }

    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()->withInput($request->only('email'))
                ->withErrors(['email' => 'Email or password is wrong.']);
        }

        $request->session()->regenerate();

        return redirect($request->user()->homeUrl());
    }

    // one-click demo for interview / visitors.
    // Kept as POST + @csrf on purpose: a GET login route would be
    // login-CSRF-able and prefetchers/bots could trigger it. The
    // 419s came from an unstable APP_KEY (see Dockerfile.vercel),
    // not from the form, which already sends @csrf.
    public function demoLogin(Request $request)
    {
        $user = User::where('email', 'demo@jmcompany.in')->firstOrFail();
        Auth::login($user);
        $request->session()->regenerate();

        return redirect($user->homeUrl());
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('landing');
    }
}
