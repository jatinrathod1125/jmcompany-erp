<?php

namespace App\Support;

/**
 * Single list of all 68 JM Company modules, grouped for the sidebar.
 * 'route' set = module is built and clickable, null = coming soon badge.
 * Phase 1 built 1-8, Phase 2 built 9-24, Phase 3 built 25-40, Phase 4 built 41-54, Phase 5 built 55-65. ALL 65 LIVE
 * Modules 66-67 (Prescriptions, Expiry / Batch) are pharmacy-only:
 * they sit in the full catalog below (landing / dashboard), and
 * groupsFor() hides them for every other business type.
 */
class Modules
{
    /** Business types the tenant sidebar knows how to tailor itself for. */
    public const TYPES = ['bakery', 'cafe', 'restaurant', 'salon', 'kirana', 'pharmacy'];

    /**
     * Full, unfiltered catalog. Landing page and dashboard use this so
     * they always show every module the platform offers.
     */
    public static function groups(): array
    {
        // Static catalog rendered in the sidebar on every page.
        // Array store = per-request memo; a shared CACHE_STORE
        // (file/database/redis) makes it cross-request. The key
        // is versioned by content edits only via TTL, so bump
        // the suffix if a deploy must invalidate immediately.
        return \Illuminate\Support\Facades\Cache::remember(
            'jm.modules.groups.v3', now()->addDay(), fn () => self::catalog());
    }

    /**
     * Catalog tailored to one business type: food businesses
     * (bakery / cafe / restaurant) keep everything except the
     * pharmacy-only modules; salon, kirana and pharmacy drop the
     * food-service modules that make no sense for them and get
     * their own group / module names. Unknown or empty types fall
     * back to the full catalog.
     */
    public static function groupsFor(?string $type): array
    {
        $type = strtolower(trim((string) $type));

        if (! in_array($type, self::TYPES, true)) {
            return self::groups();
        }

        // Module numbers hidden per type. 66-67 are pharmacy-only, so
        // every other type hides them too (added below).
        $hidden = [
            // Food: full menu / tables / kitchen flow, nothing hidden.
            'bakery' => [],
            'cafe' => [],
            'restaurant' => [],
            // Salon: no dining tables, KOT, kitchen, recipes or QR menu.
            'salon' => [14, 16, 18, 19, 20],
            // Kirana (retail): no tables, KOT, kitchen, recipes or QR menu.
            'kirana' => [14, 16, 18, 19, 20],
            // Pharmacy: additionally no variants, add-ons, combos,
            // takeaway or split bill.
            'pharmacy' => [11, 12, 13, 14, 16, 18, 19, 20, 21, 23],
        ][$type];

        if ($type !== 'pharmacy') $hidden = array_merge($hidden, [66, 67]);
        if ($type !== 'salon') $hidden[] = 68;

        $groupRenames = [
            'salon' => [
                'Menu & Product' => 'Services & Products',
                'POS & Orders' => 'POS & Appointments',
            ],
            'kirana' => [
                'Menu & Product' => 'Products',
                'POS & Orders' => 'POS & Sales',
            ],
            'pharmacy' => [
                'Menu & Product' => 'Products',
                'POS & Orders' => 'POS & Sales',
            ],
        ][$type] ?? [];

        $moduleRenames = [
            'salon' => [
                10 => 'Products / Services',
                11 => 'Variants (Duration)',
                12 => 'Add-on Services',
                13 => 'Packages',
                15 => 'AI Service Import',
                21 => 'Appointments',
                22 => 'Service Orders',
                56 => 'Service Report',
            ],
            'kirana' => [
                10 => 'Products',
                15 => 'AI Product Import',
                21 => 'Pickup Orders',
                22 => 'Home Delivery',
            ],
            'pharmacy' => [
                10 => 'Products',
                15 => 'AI Product Import',
                22 => 'Home Delivery',
            ],
        ][$type] ?? [];

        $groups = [];

        foreach (self::groups() as $group => $modules) {
            $modules = array_values(array_filter(
                $modules,
                fn ($module) => ! in_array($module['no'], $hidden, true)
            ));

            if ($modules === []) {
                continue;
            }

            foreach ($modules as &$module) {
                if (isset($moduleRenames[$module['no']])) {
                    $module['name'] = $moduleRenames[$module['no']];
                }
            }
            unset($module);

            $groups[$groupRenames[$group] ?? $group] = $modules;
        }

        return $groups;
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
            // Pharmacy-only: groupsFor() drops this whole group for
            // every business type except pharmacy.
            'Pharmacy' => [
                ['no' => 66, 'name' => 'Prescriptions',     'route' => 'tenant.prescriptions.index', 'tenant' => true],
                ['no' => 67, 'name' => 'Expiry / Batch',    'route' => 'tenant.batches.index', 'tenant' => true],
            ],
            'Salon' => [
                ['no' => 68, 'name' => 'Appointments & Packages', 'route' => 'tenant.appointments.index', 'tenant' => true],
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
