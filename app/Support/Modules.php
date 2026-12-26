<?php

namespace App\Support;

/**
 * Single list of all 65 JM Company modules, grouped for the sidebar.
 * 'route' set = module is built and clickable, null = coming soon badge.
 * Phase 1 built 1-8, Phase 2 built 9-24, Phase 3 built 25-40, Phase 4 built 41-54, Phase 5 built 55-65. ALL 65 LIVE
 */
class Modules
{
    public static function groups(): array
    {
        // Static catalog rendered in the sidebar on every page.
        // Array store = per-request memo; a shared CACHE_STORE
        // (file/database/redis) makes it cross-request. The key
        // is versioned by content edits only via TTL, so bump
        // the suffix if a deploy must invalidate immediately.
        return \Illuminate\Support\Facades\Cache::remember(
            'jm.modules.groups.v1', now()->addDay(), fn () => self::catalog());
    }

    private static function catalog(): array
    {
        return [
            'Platform' => [
                ['no' => 1,  'name' => 'Landing Page',    'route' => 'landing',            'tenant' => false],
                ['no' => 2,  'name' => 'Login / Signup',  'route' => 'login',              'tenant' => false],
                ['no' => 3,  'name' => 'My Workspace',    'route' => 'tenant.dashboard',   'tenant' => true],
                ['no' => 4,  'name' => 'Setup Wizard',    'route' => 'tenant.setup',       'tenant' => true],
                ['no' => 5,  'name' => 'Staff & Roles',   'route' => 'tenant.staff.index', 'tenant' => true],
                ['no' => 6,  'name' => 'Subscription',    'route' => 'tenant.subscription','tenant' => true],
                ['no' => 7,  'name' => 'Super Admin',     'route' => 'admin.dashboard',    'tenant' => false],
                ['no' => 8,  'name' => 'Settings',        'route' => 'tenant.settings',    'tenant' => true],
            ],
            'Menu & Product' => [
                ['no' => 9,  'name' => 'Categories',        'route' => 'tenant.categories.index', 'tenant' => true],
                ['no' => 10, 'name' => 'Products / Menu',   'route' => 'tenant.products.index', 'tenant' => true],
                ['no' => 11, 'name' => 'Variants (Size)',   'route' => 'tenant.variants.index', 'tenant' => true],
                ['no' => 12, 'name' => 'Add-ons',           'route' => 'tenant.addons.index', 'tenant' => true],
                ['no' => 13, 'name' => 'Combos',            'route' => 'tenant.combos.index', 'tenant' => true],
                ['no' => 14, 'name' => 'Recipes',           'route' => 'tenant.recipes.index', 'tenant' => true],
                ['no' => 15, 'name' => 'AI Menu Import',    'route' => 'tenant.menu-import', 'tenant' => true],
                ['no' => 16, 'name' => 'QR Menu',           'route' => 'tenant.qr-menu', 'tenant' => true],
            ],
            'POS & Orders' => [
                ['no' => 17, 'name' => 'Billing Counter',   'route' => 'tenant.pos', 'tenant' => true],
                ['no' => 18, 'name' => 'Tables',            'route' => 'tenant.tables.index', 'tenant' => true],
                ['no' => 19, 'name' => 'KOT Tickets',       'route' => 'tenant.kots', 'tenant' => true],
                ['no' => 20, 'name' => 'Kitchen Display',   'route' => 'tenant.kitchen', 'tenant' => true],
                ['no' => 21, 'name' => 'Takeaway',          'route' => 'tenant.orders', 'tenant' => true],
                ['no' => 22, 'name' => 'Delivery Orders',   'route' => 'tenant.orders', 'tenant' => true],
                ['no' => 23, 'name' => 'Split Bill',        'route' => 'tenant.orders', 'tenant' => true],
                ['no' => 24, 'name' => 'Discounts & Coupons','route' => 'tenant.coupons.index', 'tenant' => true],
                ['no' => 25, 'name' => 'Payments',          'route' => 'tenant.payments.index', 'tenant' => true],
                ['no' => 26, 'name' => 'Day Close',         'route' => 'tenant.day-close', 'tenant' => true],
            ],
            'Invoice' => [
                ['no' => 27, 'name' => 'Invoices',          'route' => 'tenant.invoices.index', 'tenant' => true],
                ['no' => 28, 'name' => 'Invoice Designer',  'route' => 'tenant.invoice-designer', 'tenant' => true],
                ['no' => 29, 'name' => 'GST Invoice PDF',   'route' => 'tenant.invoices.index', 'tenant' => true],
                ['no' => 30, 'name' => 'Thermal Receipt',   'route' => 'tenant.invoices.index', 'tenant' => true],
                ['no' => 31, 'name' => 'Refunds',           'route' => 'tenant.credit-notes', 'tenant' => true],
                ['no' => 32, 'name' => 'Due Payments',      'route' => 'tenant.dues', 'tenant' => true],
            ],
            'CRM' => [
                ['no' => 33, 'name' => 'Customers',         'route' => 'tenant.customers.index', 'tenant' => true],
                ['no' => 34, 'name' => 'Customer History',  'route' => 'tenant.customers.index', 'tenant' => true],
                ['no' => 35, 'name' => 'Loyalty Points',    'route' => 'tenant.loyalty', 'tenant' => true],
                ['no' => 36, 'name' => 'Feedback',          'route' => 'tenant.feedback', 'tenant' => true],
                ['no' => 37, 'name' => 'WhatsApp Messages', 'route' => 'tenant.whatsapp', 'tenant' => true],
                ['no' => 38, 'name' => 'Offer Campaigns',   'route' => 'tenant.campaigns', 'tenant' => true],
                ['no' => 39, 'name' => 'Birthday Reminders','route' => 'tenant.birthdays', 'tenant' => true],
                ['no' => 40, 'name' => 'Customer Groups',   'route' => 'tenant.customer-groups', 'tenant' => true],
            ],
            'Inventory' => [
                ['no' => 41, 'name' => 'Stock',             'route' => 'tenant.stock.index', 'tenant' => true],
                ['no' => 42, 'name' => 'Low Stock Alerts',  'route' => 'tenant.low-stock', 'tenant' => true],
                ['no' => 43, 'name' => 'Suppliers',         'route' => 'tenant.suppliers.index', 'tenant' => true],
                ['no' => 44, 'name' => 'Purchase Orders',   'route' => 'tenant.purchases.index', 'tenant' => true],
                ['no' => 45, 'name' => 'Goods Received',    'route' => 'tenant.purchases.index', 'tenant' => true],
                ['no' => 46, 'name' => 'Wastage',           'route' => 'tenant.wastage', 'tenant' => true],
                ['no' => 47, 'name' => 'Stock Transfer',    'route' => 'tenant.transfers', 'tenant' => true],
                ['no' => 48, 'name' => 'Barcode',           'route' => 'tenant.barcode', 'tenant' => true],
            ],
            'Staff' => [
                ['no' => 49, 'name' => 'Staff List',        'route' => 'tenant.hr.staff', 'tenant' => true],
                ['no' => 50, 'name' => 'Attendance',        'route' => 'tenant.attendance', 'tenant' => true],
                ['no' => 51, 'name' => 'Shifts',            'route' => 'tenant.shifts', 'tenant' => true],
                ['no' => 52, 'name' => 'Payroll',           'route' => 'tenant.payroll', 'tenant' => true],
                ['no' => 53, 'name' => 'Salary Advance',    'route' => 'tenant.advances', 'tenant' => true],
                ['no' => 54, 'name' => 'Performance',       'route' => 'tenant.performance', 'tenant' => true],
            ],
            'Reports' => [
                ['no' => 55, 'name' => 'Sales Report',      'route' => 'tenant.reports.sales', 'tenant' => true],
                ['no' => 56, 'name' => 'Product Report',    'route' => 'tenant.reports.products', 'tenant' => true],
                ['no' => 57, 'name' => 'GST Report',        'route' => 'tenant.reports.gst', 'tenant' => true],
                ['no' => 58, 'name' => 'Profit / Loss',     'route' => 'tenant.reports.profit-loss', 'tenant' => true],
                ['no' => 59, 'name' => 'Staff Report',      'route' => 'tenant.reports.staff', 'tenant' => true],
                ['no' => 60, 'name' => 'Export Excel/PDF',  'route' => 'tenant.reports.export', 'tenant' => true],
            ],
            'Extra' => [
                ['no' => 61, 'name' => 'Analytics',         'route' => 'tenant.analytics', 'tenant' => true],
                ['no' => 62, 'name' => 'Notifications',     'route' => 'tenant.notifications', 'tenant' => true],
                ['no' => 63, 'name' => 'Activity Log',      'route' => 'tenant.activity-log', 'tenant' => true],
                ['no' => 64, 'name' => 'Backup / Export',   'route' => 'tenant.backup', 'tenant' => true],
                ['no' => 65, 'name' => 'Public Storefront', 'route' => 'tenant.storefront', 'tenant' => true],
            ],
        ];
    }

    public static function find(int $no): ?array
    {
        foreach (self::groups() as $group => $modules) {
            foreach ($modules as $module) {
                if ($module['no'] === $no) {
                    return $module + ['group' => $group];
                }
            }
        }

        return null;
    }
}
