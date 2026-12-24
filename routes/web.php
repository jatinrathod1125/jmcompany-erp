<?php

use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\Tenant\AddonController;
use App\Http\Controllers\Tenant\CategoryController;
use App\Http\Controllers\Tenant\ComboController;
use App\Http\Controllers\Tenant\CouponController;
use App\Http\Controllers\Tenant\DashboardController;
use App\Http\Controllers\Tenant\KitchenController;
use App\Http\Controllers\Tenant\MenuImportController;
use App\Http\Controllers\Tenant\PosController;
use App\Http\Controllers\Tenant\ProductController;
use App\Http\Controllers\Tenant\QrMenuController;
use App\Http\Controllers\Tenant\RecipeController;
use App\Http\Controllers\Tenant\TableController;
use App\Http\Controllers\Tenant\VariantController;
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

    // ---- Phase 2: Menu & Product (9-16) ----
    Route::resource('categories', CategoryController::class)->except(['create', 'show', 'edit']);
    Route::resource('products', ProductController::class)->except(['show']);
    Route::post('/products/{product}/toggle', [ProductController::class, 'toggle'])->name('products.toggle');
    Route::get('/variants', [VariantController::class, 'index'])->name('variants.index');
    Route::post('/variants', [VariantController::class, 'store'])->name('variants.store');
    Route::delete('/variants/{variant}', [VariantController::class, 'destroy'])->name('variants.destroy');
    Route::resource('addons', AddonController::class)->except(['create', 'show', 'edit']);
    Route::resource('combos', ComboController::class)->only(['index', 'store', 'destroy']);
    Route::get('/recipes', [RecipeController::class, 'index'])->name('recipes.index');
    Route::get('/recipes/{product}/edit', [RecipeController::class, 'edit'])->name('recipes.edit');
    Route::put('/recipes/{product}', [RecipeController::class, 'update'])->name('recipes.update');
    Route::get('/menu-import', [MenuImportController::class, 'show'])->name('menu-import');
    Route::post('/menu-import/parse', [MenuImportController::class, 'parse'])->name('menu-import.parse');
    Route::post('/menu-import/confirm', [MenuImportController::class, 'confirm'])->name('menu-import.confirm');
    Route::get('/qr-menu', [QrMenuController::class, 'show'])->name('qr-menu');

    // ---- Phase 2: POS & Orders (17-24) ----
    Route::get('/pos', [PosController::class, 'index'])->name('pos');
    Route::post('/pos/orders', [PosController::class, 'store'])->name('pos.store');
    Route::get('/orders', [PosController::class, 'orders'])->name('orders');
    Route::post('/orders/{order}/split', [PosController::class, 'split'])->name('orders.split');
    Route::delete('/orders/{order}/held', [PosController::class, 'destroyHeld'])->name('orders.held.destroy');
    Route::resource('tables', TableController::class)->except(['create', 'show', 'edit']);
    Route::get('/kitchen', [KitchenController::class, 'board'])->name('kitchen');
    Route::post('/kitchen/{order}/status', [KitchenController::class, 'updateStatus'])->name('kitchen.status');
    Route::get('/kots', [KitchenController::class, 'kots'])->name('kots');
    Route::get('/kot/{order}', [KitchenController::class, 'kot'])->name('kot.show');
    Route::resource('coupons', CouponController::class)->only(['index', 'store', 'destroy']);

    // not-yet-built modules get a nice coming soon page
    Route::get('/module/{module}', [DashboardController::class, 'comingSoon'])
        ->whereNumber('module')->name('module');
});

// ---- Module 16: public QR menu, customers scan and open, no login ----
// note: defined after tenant group, /{tenant}/menu is not inside it
Route::get('/{tenant}/menu', [QrMenuController::class, 'publicMenu'])->name('public.menu');
