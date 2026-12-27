<?php

namespace App\Support;

/**
 * Single source of truth for roles & permissions (Module 5).
 *
 * Owner   : everything.
 * Manager : day-to-day running, but NOT subscription, backup,
 *           payroll payment, or changing business settings.
 * Cashier : billing counter, orders, invoices, payments, customer
 *           view, pharmacy counter (prescriptions + batches).
 * Kitchen : kitchen display + KOT tickets only.
 *
 * Routes use the `permission:` middleware, the sidebar hides modules
 * the role cannot open, and the Roles page renders this same matrix -
 * so the three can never drift apart.
 */
class Permissions
{
    public static function roles(): array
    {
        return [
            'owner' => ['label' => 'Owner', 'description' => 'Full access to every module, billing and settings.'],
            'manager' => ['label' => 'Manager', 'description' => 'Runs the shop day to day. No subscription, backup, payroll payment or settings changes.'],
            'cashier' => ['label' => 'Cashier', 'description' => 'Billing counter, orders, invoices, payments and customer lookup.'],
            'kitchen' => ['label' => 'Kitchen', 'description' => 'Kitchen display and KOT tickets only.'],
        ];
    }

    /** Permission catalogue, grouped the same way as the sidebar. */
    public static function groups(): array
    {
        return [
            'Platform' => [
                'dashboard.view' => 'View dashboard',
                'setup.manage' => 'Setup wizard',
                'staff.manage' => 'Manage staff & roles',
                'subscription.view' => 'View subscription',
                'subscription.manage' => 'Change subscription plan',
                'settings.view' => 'View settings',
                'settings.manage' => 'Change business settings',
            ],
            'Menu & Product' => [
                'menu.view' => 'View products / menu',
                'menu.manage' => 'Add / edit products, categories, variants, add-ons, combos, recipes',
                'menu.import' => 'AI menu import',
                'qr.view' => 'QR menu',
            ],
            'POS & Orders' => [
                'pos.use' => 'Billing counter (POS)',
                'orders.view' => 'View orders / takeaway / delivery',
                'tables.view' => 'View tables',
                'tables.manage' => 'Manage tables',
                'kitchen.view' => 'Kitchen display',
                'kitchen.update' => 'Update kitchen order status',
                'kot.view' => 'KOT tickets',
                'coupons.manage' => 'Discounts & coupons',
                'payments.view' => 'View payments',
                'payments.manage' => 'Record payments',
                'dayclose.manage' => 'Day close',
            ],
            'Invoice' => [
                'invoices.view' => 'View / print invoices',
                'invoices.manage' => 'Create invoices',
                'invoices.design' => 'Invoice designer',
                'refunds.manage' => 'Refunds / credit notes',
                'dues.view' => 'Due payments (udhar)',
            ],
            'CRM' => [
                'customers.view' => 'View customers & history',
                'customers.manage' => 'Add / edit customers',
                'crm.manage' => 'Loyalty, feedback, WhatsApp, campaigns, groups',
            ],
            'Inventory' => [
                'inventory.view' => 'View stock & low-stock alerts',
                'inventory.manage' => 'Stock adjust, wastage, transfer, barcode',
                'suppliers.manage' => 'Suppliers',
                'purchases.manage' => 'Purchase orders & goods received',
            ],
            'Pharmacy' => [
                'pharmacy.view' => 'View prescriptions, batches & expiry alerts',
                'pharmacy.manage' => 'Add prescriptions, update status, manage batches',
            ],
            'Salon' => [
                'salon.view' => 'View salon appointments, packages & memberships',
                'salon.manage' => 'Manage appointments, packages, memberships & commission',
            ],
            'Staff / HR' => [
                'hr.view' => 'View staff list, attendance, shifts, performance',
                'hr.manage' => 'Mark attendance, shifts, salary, advances',
                'payroll.view' => 'View & generate payroll',
                'payroll.pay' => 'Pay payroll',
            ],
            'Reports & Extra' => [
                'reports.view' => 'Sales / product / GST / profit-loss / staff reports',
                'reports.export' => 'Export reports (CSV / PDF)',
                'analytics.view' => 'Analytics',
                'notifications.view' => 'Notifications',
                'activity.view' => 'Activity log',
                'backup.manage' => 'Backup / export all data',
                'storefront.manage' => 'Public storefront share page',
            ],
        ];
    }

    public static function all(): array
    {
        return collect(self::groups())->flatMap(fn ($perms) => array_keys($perms))->all();
    }

    public static function label(string $permission): string
    {
        foreach (self::groups() as $perms) {
            if (isset($perms[$permission])) return $perms[$permission];
        }

        return $permission;
    }

    /** The matrix: role => permissions granted ('*' = everything). */
    public static function matrix(): array
    {
        $manager = array_values(array_diff(self::all(), [
            'setup.manage',        // owner sets up the business
            'subscription.view',   // owner-only money
            'subscription.manage',
            'settings.manage',     // manager can view, owner changes
            'backup.manage',       // full data export is owner-only
            'payroll.pay',         // manager generates, owner pays
        ]));

        return [
            'owner' => ['*'],
            'manager' => $manager,
            'cashier' => [
                'dashboard.view',
                'menu.view', 'qr.view',
                'pos.use', 'orders.view', 'tables.view', 'kot.view',
                'payments.view', 'payments.manage', 'dayclose.manage',
                'invoices.view', 'invoices.manage', 'dues.view',
                'customers.view',
                // pharmacy counter: cashier takes prescriptions,
                // dispenses and records batches (manager gets both
                // via the full catalogue, kitchen gets neither)
                'pharmacy.view', 'pharmacy.manage',
                'salon.view', 'salon.manage',
                'notifications.view',
            ],
            'kitchen' => [
                'kitchen.view', 'kitchen.update', 'kot.view',
            ],
        ];
    }

    public static function can(?string $role, string $permission): bool
    {
        $granted = self::matrix()[$role] ?? [];

        return in_array('*', $granted, true) || in_array($permission, $granted, true);
    }

    /** Expanded permission list for a role (owner gets the full catalogue). */
    public static function forRole(?string $role): array
    {
        $granted = self::matrix()[$role] ?? [];

        return in_array('*', $granted, true) ? self::all() : $granted;
    }

    /** Roles an actor may assign. A manager can never create an owner. */
    public static function assignableRoles(?string $actorRole): array
    {
        return $actorRole === 'owner'
            ? array_keys(self::roles())
            : ['manager', 'cashier', 'kitchen'];
    }

    /** Which permission a sidebar module route needs (null = always show). */
    public static function routePermission(?string $route): ?string
    {
        return [
            'tenant.dashboard' => 'dashboard.view',
            'tenant.setup' => 'setup.manage',
            'tenant.staff.index' => 'staff.manage',
            'tenant.subscription' => 'subscription.view',
            'tenant.settings' => 'settings.view',
            'tenant.categories.index' => 'menu.manage',
            'tenant.products.index' => 'menu.view',
            'tenant.variants.index' => 'menu.manage',
            'tenant.addons.index' => 'menu.manage',
            'tenant.combos.index' => 'menu.manage',
            'tenant.recipes.index' => 'menu.manage',
            'tenant.menu-import' => 'menu.import',
            'tenant.qr-menu' => 'qr.view',
            'tenant.pos' => 'pos.use',
            'tenant.tables.index' => 'tables.view',
            'tenant.kots' => 'kot.view',
            'tenant.kitchen' => 'kitchen.view',
            'tenant.orders' => 'orders.view',
            'tenant.coupons.index' => 'coupons.manage',
            'tenant.payments.index' => 'payments.view',
            'tenant.day-close' => 'dayclose.manage',
            'tenant.invoices.index' => 'invoices.view',
            'tenant.invoice-designer' => 'invoices.design',
            'tenant.credit-notes' => 'refunds.manage',
            'tenant.dues' => 'dues.view',
            'tenant.customers.index' => 'customers.view',
            'tenant.loyalty' => 'crm.manage',
            'tenant.feedback' => 'crm.manage',
            'tenant.whatsapp' => 'crm.manage',
            'tenant.campaigns' => 'crm.manage',
            'tenant.birthdays' => 'crm.manage',
            'tenant.customer-groups' => 'crm.manage',
            'tenant.stock.index' => 'inventory.view',
            'tenant.low-stock' => 'inventory.view',
            'tenant.suppliers.index' => 'suppliers.manage',
            'tenant.purchases.index' => 'purchases.manage',
            'tenant.prescriptions.index' => 'pharmacy.view',
            'tenant.prescriptions.create' => 'pharmacy.manage',
            'tenant.prescriptions.show' => 'pharmacy.view',
            'tenant.batches.index' => 'pharmacy.view',
            'tenant.appointments.index' => 'salon.view',
            'tenant.wastage' => 'inventory.manage',
            'tenant.transfers' => 'inventory.manage',
            'tenant.barcode' => 'inventory.manage',
            'tenant.hr.staff' => 'hr.view',
            'tenant.attendance' => 'hr.view',
            'tenant.shifts' => 'hr.view',
            'tenant.payroll' => 'payroll.view',
            'tenant.advances' => 'hr.manage',
            'tenant.performance' => 'hr.view',
            'tenant.reports.sales' => 'reports.view',
            'tenant.reports.products' => 'reports.view',
            'tenant.reports.gst' => 'reports.view',
            'tenant.reports.profit-loss' => 'reports.view',
            'tenant.reports.staff' => 'reports.view',
            'tenant.reports.export' => 'reports.export',
            'tenant.analytics' => 'analytics.view',
            'tenant.notifications' => 'notifications.view',
            'tenant.activity-log' => 'activity.view',
            'tenant.backup' => 'backup.manage',
            'tenant.storefront' => 'storefront.manage',
        ][$route] ?? null;
    }

    /** Can this user see a sidebar module? Super admin sees everything. */
    public static function canSeeRoute($user, ?string $route): bool
    {
        if (! $user) return false;
        if ($user->is_super_admin) return true;
        if ($route === 'admin.dashboard') return false;
        if (in_array($route, ['landing', 'login'], true)) return false;

        $permission = self::routePermission($route);

        return $permission === null || self::can($user->role, $permission);
    }

    /** Data for the staff-form permission preview (Alpine). */
    public static function preview(): array
    {
        $preview = [];
        foreach (self::roles() as $role => $info) {
            $granted = self::forRole($role);
            $preview[$role] = [
                'label' => $info['label'],
                'description' => $info['description'],
                'can' => collect($granted)->map(fn ($p) => self::label($p))->values()->all(),
                'cannot' => collect(array_diff(self::all(), $granted))
                    ->map(fn ($p) => self::label($p))->values()->all(),
            ];
        }

        return $preview;
    }
}
