<?php

use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\Tenant\DashboardController;
use App\Http\Controllers\Tenant\SettingsController;
use App\Http\Controllers\Tenant\SetupController;
use App\Http\Controllers\Tenant\StaffController;
use App\Http\Controllers\Tenant\SubscriptionController;
use Illuminate\Support\Facades\Route;

// ---- Module 1: landing page ----
Route::get('/', LandingController::class)->name('landing');

// ---- Module 2: auth ----
Route::middleware('guest')->group(function () {
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/demo-login', [AuthController::class, 'demoLogin'])->name('demo.login');
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// generic /dashboard sends each user to their own workspace
Route::get('/dashboard', fn () => redirect(auth()->user()->homeUrl()))
    ->middleware('auth')->name('dashboard');

// ---- Module 7: super admin ----
Route::middleware(['auth', 'superadmin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminController::class, 'dashboard'])->name('dashboard');
    Route::post('/tenants/{tenant}/toggle', [AdminController::class, 'toggleStatus'])
        ->name('tenants.toggle');
});

// ---- Module 3: tenant workspace, URL like /sweet-bakery/dashboard ----
// tenant middleware resolves slug + checks the user belongs to it.
Route::middleware(['auth', 'tenant'])->prefix('{tenant}')->name('tenant.')->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    // Module 4: setup wizard
    Route::get('/setup', [SetupController::class, 'show'])->name('setup');
    Route::post('/setup', [SetupController::class, 'store'])->name('setup.store');

    // Module 5: staff & roles (owner/manager only)
    Route::middleware('role:owner,manager')->group(function () {
        Route::resource('staff', StaffController::class)->except(['show']);
    });

    // Module 6: subscription (owner only for upgrade)
    Route::get('/subscription', [SubscriptionController::class, 'show'])->name('subscription');
    Route::post('/subscription/upgrade', [SubscriptionController::class, 'upgrade'])
        ->middleware('role:owner')->name('subscription.upgrade');

    // Module 8: settings
    Route::get('/settings', [SettingsController::class, 'show'])
        ->middleware('role:owner,manager')->name('settings');
    Route::put('/settings', [SettingsController::class, 'update'])
        ->middleware('role:owner,manager')->name('settings.update');

    // not-yet-built modules get a nice coming soon page
    Route::get('/module/{module}', [DashboardController::class, 'comingSoon'])
        ->whereNumber('module')->name('module');
});
