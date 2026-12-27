<?php

use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\LeadController;
use App\Http\Controllers\Tenant\AddonController;
use App\Http\Controllers\Tenant\BatchController;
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
use App\Http\Controllers\Tenant\PrescriptionController;
use App\Http\Controllers\Tenant\ProductController;
use App\Http\Controllers\Tenant\QrMenuController;
use App\Http\Controllers\Tenant\RecipeController;
use App\Http\Controllers\Tenant\TableController;
use App\Http\Controllers\Tenant\VariantController;
use App\Http\Controllers\Tenant\SalonBookingController;
use App\Http\Controllers\Tenant\SettingsController;
use App\Http\Controllers\Tenant\SetupController;
use App\Http\Controllers\Tenant\StaffController;
use App\Http\Controllers\Tenant\SubscriptionController;
use App\Models\Tenant;
use Illuminate\Support\Facades\Route;

// ---- Module 1: landing page ----
Route::get('/', LandingController::class)->name('landing');
Route::post('/demo-request', [LeadController::class, 'store'])
    ->middleware('throttle:10,1')->name('demo.request');

// ---- Module 2: auth ----
Route::middleware('guest')->group(function () {
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/demo-login', [AuthController::class, 'demoLogin'])->name('demo.login');
    Route::get('/forgot-password', [AuthController::class, 'showForgot'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'forgot'])->name('password.email');
    Route::get('/reset-password/{token}', [AuthController::class, 'showReset'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'reset'])->name('password.update');
});
// signed email-verification link (optional, never blocks login)
Route::get('/email/verify/{id}/{hash}', [AuthController::class, 'verifyEmail'])
    ->middleware('signed')->name('verification.verify');
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// generic /dashboard sends each user to their own workspace
Route::get('/dashboard', fn () => redirect(auth()->user()->homeUrl()))
    ->middleware('auth')->name('dashboard');

// ---- Module 7: super admin ----
Route::middleware(['auth', 'superadmin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminController::class, 'dashboard'])->name('dashboard');
    Route::get('/tenants', [AdminController::class, 'tenants'])->name('tenants');
    Route::get('/tenants/{tenant}', [AdminController::class, 'tenantShow'])->name('tenants.show');
    Route::post('/tenants/{tenant}/toggle', [AdminController::class, 'toggleStatus'])->name('tenants.toggle');
    Route::post('/tenants/{tenant}/note', [AdminController::class, 'tenantNote'])->name('tenants.note');
    Route::post('/tenants/{tenant}/plan', [AdminController::class, 'tenantPlan'])->name('tenants.plan');
    Route::post('/tenants/{tenant}/impersonate', [AdminController::class, 'impersonate'])->name('tenants.impersonate');
    Route::get('/billing', [AdminController::class, 'billing'])->name('billing');
    Route::post('/billing', [AdminController::class, 'billingRecord'])->name('billing.record');
    Route::post('/billing/{payment}/refund', [AdminController::class, 'billingRefund'])->name('billing.refund');
    Route::get('/billing/{payment}/invoice', [AdminController::class, 'billingInvoice'])->name('billing.invoice');
    Route::get('/plans', [AdminController::class, 'plans'])->name('plans');
    Route::put('/plans/{plan}', [AdminController::class, 'planUpdate'])->name('plans.update');
    Route::get('/announcements', [AdminController::class, 'announcements'])->name('announcements');
    Route::post('/announcements', [AdminController::class, 'announcementStore'])->name('announcements.store');
    Route::post('/announcements/{announcement}/toggle', [AdminController::class, 'announcementToggle'])->name('announcements.toggle');
    Route::get('/audit', [AdminController::class, 'audit'])->name('audit');
    Route::get('/system', [AdminController::class, 'system'])->name('system');
    Route::put('/settings', [AdminController::class, 'settingsUpdate'])->name('settings.update');
    Route::get('/leads', [AdminController::class, 'leads'])->name('leads');
    Route::post('/leads/{lead}/status', [AdminController::class, 'leadStatus'])->name('leads.status');
    Route::get('/coupons', [AdminController::class, 'coupons'])->name('coupons');
    Route::post('/coupons', [AdminController::class, 'couponStore'])->name('coupons.store');
    Route::post('/coupons/{coupon}/toggle', [AdminController::class, 'couponToggle'])->name('coupons.toggle');
});
// exit impersonation: current user is the tenant owner, so this
// cannot live inside the superadmin group
Route::post('/admin/stop-impersonate', [AdminController::class, 'stopImpersonate'])
    ->middleware('auth')->name('admin.stop-impersonate');

// ---- Module 3: tenant workspace, URL like /sweet-bakery/dashboard ----
// tenant middleware resolves slug + checks the user belongs to it.
// Every module route also carries a permission: check from
// App\Support\Permissions (owner all, manager most, cashier billing,
// kitchen only kitchen/KOT).
Route::middleware(['auth', 'tenant'])->prefix('{tenant}')->name('tenant.')->group(function () {
    Route::get('/dashboard', DashboardController::class)
        ->middleware('permission:dashboard.view')->name('dashboard');

    // Module 4: setup wizard (owner only)
    Route::middleware('permission:setup.manage')->group(function () {
        Route::get('/setup', [SetupController::class, 'show'])->name('setup');
        Route::post('/setup', [SetupController::class, 'store'])->name('setup.store');
    });

    // Module 5: staff & roles (owner/manager; manager cannot touch owners)
    Route::middleware('permission:staff.manage')->group(function () {
        Route::get('/roles', [StaffController::class, 'roles'])->name('roles');
        Route::resource('staff', StaffController::class)->except(['show']);
    });

    // Module 6: subscription (owner only)
    Route::get('/subscription', [SubscriptionController::class, 'show'])
        ->middleware('permission:subscription.view')->name('subscription');
    Route::post('/subscription/upgrade', [SubscriptionController::class, 'upgrade'])
        ->middleware('permission:subscription.manage')->name('subscription.upgrade');

    // Module 8: settings (manager can view, owner changes)
    Route::get('/settings', [SettingsController::class, 'show'])
        ->middleware('permission:settings.view')->name('settings');
    Route::put('/settings', [SettingsController::class, 'update'])
        ->middleware('permission:settings.manage')->name('settings.update');

    // ---- Phase 2: Menu & Product (9-16) ----
    Route::middleware('permission:menu.manage')->group(function () {
        Route::resource('categories', CategoryController::class)->except(['create', 'show', 'edit']);
        Route::resource('products', ProductController::class)->except(['index', 'show']);
        Route::post('/products/{product}/toggle', [ProductController::class, 'toggle'])->name('products.toggle');
        Route::get('/variants', [VariantController::class, 'index'])->name('variants.index');
        Route::post('/variants', [VariantController::class, 'store'])->name('variants.store');
        Route::delete('/variants/{variant}', [VariantController::class, 'destroy'])->name('variants.destroy');
        Route::resource('addons', AddonController::class)->except(['create', 'show', 'edit']);
        Route::resource('combos', ComboController::class)->only(['index', 'store', 'destroy']);
        Route::get('/recipes', [RecipeController::class, 'index'])->name('recipes.index');
        Route::get('/recipes/{product}/edit', [RecipeController::class, 'edit'])->name('recipes.edit');
        Route::put('/recipes/{product}', [RecipeController::class, 'update'])->name('recipes.update');
    });
    Route::get('/products', [ProductController::class, 'index'])
        ->middleware('permission:menu.view')->name('products.index');
    Route::middleware('permission:menu.import')->group(function () {
        Route::get('/menu-import', [MenuImportController::class, 'show'])->name('menu-import');
        Route::post('/menu-import/parse', [MenuImportController::class, 'parse'])->name('menu-import.parse');
        Route::post('/menu-import/confirm', [MenuImportController::class, 'confirm'])->name('menu-import.confirm');
    });
    Route::get('/qr-menu', [QrMenuController::class, 'show'])
        ->middleware('permission:qr.view')->name('qr-menu');

    // ---- Phase 2: POS & Orders (17-24) ----
    Route::middleware('permission:pos.use')->group(function () {
        Route::get('/pos', [PosController::class, 'index'])->name('pos');
        Route::post('/pos/orders', [PosController::class, 'store'])->name('pos.store');
        Route::post('/pos/orders/{order}/resume', [PosController::class, 'resumeHeld'])->name('pos.resume');
    });
    Route::middleware('permission:orders.view')->group(function () {
        Route::get('/orders', [PosController::class, 'orders'])->name('orders');
        Route::post('/orders/{order}/split', [PosController::class, 'split'])->name('orders.split');
        Route::delete('/orders/{order}/held', [PosController::class, 'destroyHeld'])->name('orders.held.destroy');
    });
    Route::get('/tables', [TableController::class, 'index'])
        ->middleware('permission:tables.view')->name('tables.index');
    Route::middleware('permission:tables.manage')->group(function () {
        Route::resource('tables', TableController::class)->except(['index', 'create', 'show', 'edit']);
    });
    Route::get('/kitchen', [KitchenController::class, 'board'])
        ->middleware('permission:kitchen.view')->name('kitchen');
    Route::post('/kitchen/{order}/status', [KitchenController::class, 'updateStatus'])
        ->middleware('permission:kitchen.update')->name('kitchen.status');
    Route::middleware('permission:kot.view')->group(function () {
        Route::get('/kots', [KitchenController::class, 'kots'])->name('kots');
        Route::get('/kot/{order}', [KitchenController::class, 'kot'])->name('kot.show');
    });
    Route::resource('coupons', CouponController::class)->only(['index', 'store', 'destroy'])
        ->middleware('permission:coupons.manage');

    // ---- Phase 3: Payments & Day Close (25-26) ----
    Route::get('/payments', [PaymentController::class, 'index'])
        ->middleware('permission:payments.view')->name('payments.index');
    Route::post('/payments', [PaymentController::class, 'store'])
        ->middleware('permission:payments.manage')->name('payments.store');
    Route::middleware('permission:dayclose.manage')->group(function () {
        Route::get('/day-close', [PaymentController::class, 'dayClose'])->name('day-close');
        Route::post('/day-close', [PaymentController::class, 'storeDayClose'])->name('day-close.store');
    });

    // ---- Phase 3: Invoice (27-32) ----
    Route::middleware('permission:invoices.view')->group(function () {
        Route::get('/invoices', [InvoiceController::class, 'index'])->name('invoices.index');
        Route::get('/invoices/{invoice}/print', [InvoiceController::class, 'print'])->name('invoices.print');
        Route::get('/invoices/{invoice}/thermal', [InvoiceController::class, 'thermal'])->name('invoices.thermal');
    });
    Route::middleware('permission:invoices.manage')->group(function () {
        Route::get('/invoices/create', [InvoiceController::class, 'create'])->name('invoices.create');
        Route::post('/invoices', [InvoiceController::class, 'store'])->name('invoices.store');
        Route::post('/invoices/from-order/{order}', [InvoiceController::class, 'fromOrder'])->name('invoices.from-order');
    });
    Route::middleware('permission:invoices.design')->group(function () {
        Route::get('/invoice-designer', [InvoiceController::class, 'designer'])->name('invoice-designer');
        Route::put('/invoice-designer', [InvoiceController::class, 'designerUpdate'])->name('invoice-designer.update');
    });
    Route::middleware('permission:refunds.manage')->group(function () {
        Route::get('/credit-notes', [InvoiceController::class, 'creditNotes'])->name('credit-notes');
        Route::post('/credit-notes', [InvoiceController::class, 'storeCreditNote'])->name('credit-notes.store');
    });
    Route::get('/dues', [InvoiceController::class, 'dues'])
        ->middleware('permission:dues.view')->name('dues');

    // ---- Phase 3: CRM (33-40) ----
    Route::middleware('permission:customers.view')->group(function () {
        Route::resource('customers', CustomerController::class)->only(['index', 'show']);
    });
    Route::middleware('permission:customers.manage')->group(function () {
        Route::resource('customers', CustomerController::class)->only(['store', 'update', 'destroy']);
    });
    Route::middleware('permission:crm.manage')->group(function () {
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
    });

    // ---- Phase 4: Inventory (41-48) ----
    Route::middleware('permission:inventory.view')->group(function () {
        Route::get('/stock', [InventoryController::class, 'index'])->name('stock.index');
        Route::get('/low-stock', [InventoryController::class, 'lowStock'])->name('low-stock');
    });
    Route::middleware('permission:inventory.manage')->group(function () {
        Route::post('/stock/{product}/adjust', [InventoryController::class, 'adjust'])->name('stock.adjust');
        Route::post('/stock/{product}/alert', [InventoryController::class, 'updateAlert'])->name('stock.alert');
        Route::get('/wastage', [InventoryController::class, 'wastage'])->name('wastage');
        Route::post('/wastage', [InventoryController::class, 'storeWastage'])->name('wastage.store');
        Route::get('/stock-transfers', [InventoryController::class, 'transfers'])->name('transfers');
        Route::post('/stock-transfers', [InventoryController::class, 'storeTransfer'])->name('transfers.store');
        Route::delete('/stock-transfers/{transfer}', [InventoryController::class, 'destroyTransfer'])->name('transfers.destroy');
        Route::get('/barcode', [InventoryController::class, 'barcode'])->name('barcode');
    });
    Route::resource('suppliers', SupplierController::class)->only(['index','store','update','destroy'])
        ->middleware('permission:suppliers.manage');
    Route::middleware('permission:purchases.manage')->group(function () {
        Route::get('/purchases', [PurchaseController::class, 'index'])->name('purchases.index');
        Route::get('/purchases/create', [PurchaseController::class, 'create'])->name('purchases.create');
        Route::post('/purchases', [PurchaseController::class, 'store'])->name('purchases.store');
        Route::get('/purchases/{purchase}', [PurchaseController::class, 'show'])->name('purchases.show');
        Route::post('/purchases/{purchase}/receive', [PurchaseController::class, 'receive'])->name('purchases.receive');
        Route::post('/purchases/{purchase}/cancel', [PurchaseController::class, 'cancel'])->name('purchases.cancel');
    });

    // ---- Pharmacy: prescriptions + product batches / expiry ----
    // manage first: /prescriptions/create must win over the
    // /prescriptions/{prescription} show wildcard below
    Route::middleware('permission:pharmacy.manage')->group(function () {
        Route::resource('prescriptions', PrescriptionController::class)
            ->only(['create', 'store']);
        Route::patch('/prescriptions/{prescription}/status',
            [PrescriptionController::class, 'updateStatus'])->name('prescriptions.status');
        Route::post('/batches', [BatchController::class, 'store'])->name('batches.store');
        Route::delete('/batches/{batch}', [BatchController::class, 'destroy'])->name('batches.destroy');
    });
    Route::middleware('permission:pharmacy.view')->group(function () {
        Route::resource('prescriptions', PrescriptionController::class)
            ->only(['index', 'show']);
        Route::get('/batches', [BatchController::class, 'index'])->name('batches.index');
    });

    // Salon booking: appointments calendar, packages, memberships, commission
    Route::middleware('permission:salon.view')->group(function () {
        Route::get('/appointments', [SalonBookingController::class,'index'])->name('appointments.index');
    });
    Route::middleware('permission:salon.manage')->group(function () {
        Route::post('/appointments/{appointment}/status',[SalonBookingController::class,'status'])->name('appointments.status');
        Route::post('/salon/packages',[SalonBookingController::class,'storePackage'])->name('salon.packages.store');
        Route::post('/salon/packages/{package}/toggle',[SalonBookingController::class,'togglePackage'])->name('salon.packages.toggle');
        Route::post('/salon/memberships',[SalonBookingController::class,'storeMembership'])->name('salon.memberships.store');
        Route::post('/salon/commission/{user}',[SalonBookingController::class,'commission'])->name('salon.commission');
    });

    // ---- Phase 4: Staff / HR (49-54) ----
    Route::middleware('permission:hr.view')->group(function () {
        Route::get('/hr/staff', [HrController::class, 'staff'])->name('hr.staff');
        Route::get('/attendance', [HrController::class, 'attendance'])->name('attendance');
        Route::get('/shifts', [HrController::class, 'shifts'])->name('shifts');
        Route::get('/performance', [HrController::class, 'performance'])->name('performance');
    });
    Route::middleware('permission:hr.manage')->group(function () {
        Route::post('/hr/staff/{user}/salary', [HrController::class, 'updateSalary'])->name('hr.salary');
        Route::post('/attendance', [HrController::class, 'storeAttendance'])->name('attendance.store');
        Route::post('/shifts', [HrController::class, 'storeShift'])->name('shifts.store');
        Route::post('/shifts/assign', [HrController::class, 'assignShift'])->name('shifts.assign');
        Route::get('/advances', [HrController::class, 'advances'])->name('advances');
        Route::post('/advances', [HrController::class, 'storeAdvance'])->name('advances.store');
    });
    Route::middleware('permission:payroll.view')->group(function () {
        Route::get('/payroll', [HrController::class, 'payroll'])->name('payroll');
        Route::post('/payroll/generate', [HrController::class, 'generatePayroll'])->name('payroll.generate');
    });
    // paying salary is owner-only, manager only generates
    Route::post('/payroll/{payroll}/pay', [HrController::class, 'payPayroll'])
        ->middleware('permission:payroll.pay')->name('payroll.pay');

    // ---- Phase 5: Reports (55-60) ----
    Route::middleware('permission:reports.view')->group(function () {
        Route::get('/reports/sales', [ReportController::class, 'sales'])->name('reports.sales');
        Route::get('/reports/products', [ReportController::class, 'products'])->name('reports.products');
        Route::get('/reports/gst', [ReportController::class, 'gst'])->name('reports.gst');
        Route::get('/reports/profit-loss', [ReportController::class, 'profitLoss'])->name('reports.profit-loss');
        Route::get('/reports/staff', [ReportController::class, 'staff'])->name('reports.staff');
    });
    Route::middleware('permission:reports.export')->group(function () {
        Route::get('/reports/export', [ReportController::class, 'export'])->name('reports.export');
        Route::get('/reports/export/{type}.csv', [ReportController::class, 'exportCsv'])->name('reports.export.csv');
        Route::get('/reports/export/print', [ReportController::class, 'exportPrint'])->name('reports.export.print');
    });

    // ---- Phase 5: Extra (61-65) ----
    Route::get('/analytics', [ExtraController::class, 'analytics'])
        ->middleware('permission:analytics.view')->name('analytics');
    Route::middleware('permission:notifications.view')->group(function () {
        Route::get('/notifications', [ExtraController::class, 'notifications'])->name('notifications');
        Route::post('/notifications/read-all', [ExtraController::class, 'markAllRead'])->name('notifications.read-all');
        Route::post('/notifications/{notification}/read', [ExtraController::class, 'markRead'])->name('notifications.read');
    });
    Route::get('/activity-log', [ExtraController::class, 'activity'])
        ->middleware('permission:activity.view')->name('activity-log');
    // full data backup is owner-only
    Route::middleware('permission:backup.manage')->group(function () {
        Route::get('/backup', [ExtraController::class, 'backup'])->name('backup');
        Route::get('/backup/download.json', [ExtraController::class, 'backupJson'])->name('backup.json');
    });
    Route::get('/storefront', [StorefrontController::class, 'share'])
        ->middleware('permission:storefront.manage')->name('storefront');

    // not-yet-built modules get a nice coming soon page
    Route::get('/module/{module}', [DashboardController::class, 'comingSoon'])
        ->middleware('permission:dashboard.view')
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
Route::get('/{tenant}/book/slots',[SalonBookingController::class,'slots'])->name('public.salon.slots');
Route::post('/{tenant}/book',[SalonBookingController::class,'book'])->middleware('throttle:10,1')->name('public.salon.book');

// ---- Tenant root: /{slug} (e.g. /jm-pharmacy) ----
// People share/remember the short URL, so it must not 404: the tenant's
// own staff (and super admin) go to their workspace, everyone else to
// the public storefront. Defined LAST so single-segment app routes
// (/login, /register, /admin, /dashboard, ...) always win, and the
// where() constraint also excludes those reserved words plus anything
// with a dot (favicon.ico, files) — only real slug shapes match.
// Unknown slugs still 404; suspended tenants 404 via public.store.
Route::get('/{tenant}', function (string $tenant) {
    $model = Tenant::where('slug', $tenant)->first();

    abort_if(! $model, 404, 'Business not found');

    $user = auth()->user();

    if ($user && ($user->is_super_admin || $user->tenant_id === $model->id)) {
        // own tenant: homeUrl() handles setup wizard / kitchen landing;
        // super admin visiting someone else's tenant: straight to dashboard
        return $user->tenant_id === $model->id
            ? redirect($user->homeUrl())
            : redirect()->route('tenant.dashboard', $model);
    }

    return redirect()->route('public.store', $model);
})->where('tenant', '(?!login$|register$|logout$|admin$|dashboard$|demo-login$|forgot-password$|reset-password$|email$)[a-z0-9-]+')
    ->name('tenant.home');
