<?php

use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\Tenant\AddonController;
use App\Http\Controllers\Tenant\CategoryController;
use App\Http\Controllers\Tenant\ComboController;
use App\Http\Controllers\Tenant\CouponController;
use App\Http\Controllers\Tenant\CrmController;
use App\Http\Controllers\Tenant\CustomerController;
use App\Http\Controllers\Tenant\HrController;
use App\Http\Controllers\Tenant\InventoryController;
use App\Http\Controllers\Tenant\PurchaseController;
use App\Http\Controllers\Tenant\SupplierController;
use App\Http\Controllers\Tenant\InvoiceController;
use App\Http\Controllers\Tenant\PaymentController;
use App\Http\Controllers\Tenant\DashboardController;
use App\Http\Controllers\Tenant\ExtraController;
use App\Http\Controllers\Tenant\ReportController;
use App\Http\Controllers\Tenant\StorefrontController;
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

    // ---- Phase 3: Payments & Day Close (25-26) ----
    Route::get('/payments', [PaymentController::class, 'index'])->name('payments.index');
    Route::post('/payments', [PaymentController::class, 'store'])->name('payments.store');
    Route::get('/day-close', [PaymentController::class, 'dayClose'])->name('day-close');
    Route::post('/day-close', [PaymentController::class, 'storeDayClose'])->name('day-close.store');

    // ---- Phase 3: Invoice (27-32) ----
    Route::get('/invoices', [InvoiceController::class, 'index'])->name('invoices.index');
    Route::get('/invoices/create', [InvoiceController::class, 'create'])->name('invoices.create');
    Route::post('/invoices', [InvoiceController::class, 'store'])->name('invoices.store');
    Route::post('/invoices/from-order/{order}', [InvoiceController::class, 'fromOrder'])->name('invoices.from-order');
    Route::get('/invoice-designer', [InvoiceController::class, 'designer'])->name('invoice-designer');
    Route::put('/invoice-designer', [InvoiceController::class, 'designerUpdate'])->name('invoice-designer.update');
    Route::get('/invoices/{invoice}/print', [InvoiceController::class, 'print'])->name('invoices.print');
    Route::get('/invoices/{invoice}/thermal', [InvoiceController::class, 'thermal'])->name('invoices.thermal');
    Route::get('/credit-notes', [InvoiceController::class, 'creditNotes'])->name('credit-notes');
    Route::post('/credit-notes', [InvoiceController::class, 'storeCreditNote'])->name('credit-notes.store');
    Route::get('/dues', [InvoiceController::class, 'dues'])->name('dues');

    // ---- Phase 3: CRM (33-40) ----
    Route::resource('customers', CustomerController::class)->except(['create', 'edit']);
    Route::get('/loyalty', [CustomerController::class, 'loyalty'])->name('loyalty');
    Route::put('/loyalty/settings', [CustomerController::class, 'loyaltySettings'])->name('loyalty.settings');
    Route::post('/loyalty/adjust', [CustomerController::class, 'loyaltyAdjust'])->name('loyalty.adjust');
    Route::get('/birthdays', [CustomerController::class, 'birthdays'])->name('birthdays');
    Route::get('/customer-groups', [CustomerController::class, 'groups'])->name('customer-groups');
    Route::post('/customer-groups/assign', [CustomerController::class, 'groupAssign'])->name('customer-groups.assign');
    Route::get('/crm/feedback', [CrmController::class, 'feedback'])->name('feedback');
    Route::post('/feedback/{feedback}/read', [CrmController::class, 'feedbackRead'])->name('feedback.read');
    Route::get('/whatsapp', [CrmController::class, 'whatsapp'])->name('whatsapp');
    Route::post('/whatsapp/templates', [CrmController::class, 'whatsappSave'])->name('whatsapp.save');
    Route::get('/campaigns', [CrmController::class, 'campaigns'])->name('campaigns');
    Route::post('/campaigns', [CrmController::class, 'campaignStore'])->name('campaigns.store');

    // ---- Phase 4: Inventory (41-48) ----
    Route::get('/stock', [InventoryController::class, 'index'])->name('stock.index');
    Route::post('/stock/{product}/adjust', [InventoryController::class, 'adjust'])->name('stock.adjust');
    Route::post('/stock/{product}/alert', [InventoryController::class, 'updateAlert'])->name('stock.alert');
    Route::get('/low-stock', [InventoryController::class, 'lowStock'])->name('low-stock');
    Route::resource('suppliers', SupplierController::class)->only(['index','store','update','destroy']);
    Route::get('/purchases', [PurchaseController::class, 'index'])->name('purchases.index');
    Route::get('/purchases/create', [PurchaseController::class, 'create'])->name('purchases.create');
    Route::post('/purchases', [PurchaseController::class, 'store'])->name('purchases.store');
    Route::get('/purchases/{purchase}', [PurchaseController::class, 'show'])->name('purchases.show');
    Route::post('/purchases/{purchase}/receive', [PurchaseController::class, 'receive'])->name('purchases.receive');
    Route::post('/purchases/{purchase}/cancel', [PurchaseController::class, 'cancel'])->name('purchases.cancel');
    Route::get('/wastage', [InventoryController::class, 'wastage'])->name('wastage');
    Route::post('/wastage', [InventoryController::class, 'storeWastage'])->name('wastage.store');
    Route::get('/stock-transfers', [InventoryController::class, 'transfers'])->name('transfers');
    Route::post('/stock-transfers', [InventoryController::class, 'storeTransfer'])->name('transfers.store');
    Route::get('/barcode', [InventoryController::class, 'barcode'])->name('barcode');

    // ---- Phase 4: Staff / HR (49-54) ----
    Route::get('/hr/staff', [HrController::class, 'staff'])->name('hr.staff');
    Route::post('/hr/staff/{user}/salary', [HrController::class, 'updateSalary'])->name('hr.salary');
    Route::get('/attendance', [HrController::class, 'attendance'])->name('attendance');
    Route::post('/attendance', [HrController::class, 'storeAttendance'])->name('attendance.store');
    Route::get('/shifts', [HrController::class, 'shifts'])->name('shifts');
    Route::post('/shifts', [HrController::class, 'storeShift'])->name('shifts.store');
    Route::post('/shifts/assign', [HrController::class, 'assignShift'])->name('shifts.assign');
    Route::get('/payroll', [HrController::class, 'payroll'])->name('payroll');
    Route::post('/payroll/generate', [HrController::class, 'generatePayroll'])->name('payroll.generate');
    Route::post('/payroll/{payroll}/pay', [HrController::class, 'payPayroll'])->name('payroll.pay');
    Route::get('/advances', [HrController::class, 'advances'])->name('advances');
    Route::post('/advances', [HrController::class, 'storeAdvance'])->name('advances.store');
    Route::get('/performance', [HrController::class, 'performance'])->name('performance');

    // ---- Phase 5: Reports (55-60) ----
    Route::get('/reports/sales', [ReportController::class, 'sales'])->name('reports.sales');
    Route::get('/reports/products', [ReportController::class, 'products'])->name('reports.products');
    Route::get('/reports/gst', [ReportController::class, 'gst'])->name('reports.gst');
    Route::get('/reports/profit-loss', [ReportController::class, 'profitLoss'])->name('reports.profit-loss');
    Route::get('/reports/staff', [ReportController::class, 'staff'])->name('reports.staff');
    Route::get('/reports/export', [ReportController::class, 'export'])->name('reports.export');
    Route::get('/reports/export/{type}.csv', [ReportController::class, 'exportCsv'])->name('reports.export.csv');
    Route::get('/reports/export/print', [ReportController::class, 'exportPrint'])->name('reports.export.print');

    // ---- Phase 5: Extra (61-65) ----
    Route::get('/analytics', [ExtraController::class, 'analytics'])->name('analytics');
    Route::get('/notifications', [ExtraController::class, 'notifications'])->name('notifications');
    Route::post('/notifications/read-all', [ExtraController::class, 'markAllRead'])->name('notifications.read-all');
    Route::post('/notifications/{notification}/read', [ExtraController::class, 'markRead'])->name('notifications.read');
    Route::get('/activity-log', [ExtraController::class, 'activity'])->name('activity-log');
    Route::get('/backup', [ExtraController::class, 'backup'])->name('backup');
    Route::get('/backup/download.json', [ExtraController::class, 'backupJson'])->name('backup.json');
    Route::get('/storefront', [StorefrontController::class, 'share'])->name('storefront');

    // not-yet-built modules get a nice coming soon page
    Route::get('/module/{module}', [DashboardController::class, 'comingSoon'])
        ->whereNumber('module')->name('module');
});

// ---- Module 16: public QR menu, customers scan and open, no login ----
// note: defined after tenant group, /{tenant}/menu is not inside it
Route::get('/{tenant}/menu', [QrMenuController::class, 'publicMenu'])->name('public.menu');

// ---- Module 36: public feedback form, no login ----
Route::get('/{tenant}/feedback', [CrmController::class, 'publicFeedback'])->name('public.feedback');
Route::post('/{tenant}/feedback', [CrmController::class, 'storePublicFeedback']);

// ---- Module 65: public storefront, order on WhatsApp, no login ----
Route::get('/{tenant}/store', [StorefrontController::class, 'show'])->name('public.store');
