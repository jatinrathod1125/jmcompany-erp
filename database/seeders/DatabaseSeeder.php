<?php

namespace Database\Seeders;

use App\Models\Plan;
use App\Models\Tenant;
use App\Models\User;
use App\Support\SampleData;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // ---- subscription plans ----
        $plans = collect([
            ['name' => 'Free', 'slug' => 'free', 'price' => 0, 'max_users' => 2, 'max_products' => 100,
             'features' => ['1 business', 'Billing & invoice', '100 products', 'Basic reports']],
            ['name' => 'Growth', 'slug' => 'growth', 'price' => 499, 'max_users' => 10, 'max_products' => 1000,
             'features' => ['Everything in Free', 'AI menu import', 'CRM & loyalty', 'Inventory', 'WhatsApp offers']],
            ['name' => 'Pro', 'slug' => 'pro', 'price' => 999, 'max_users' => 50, 'max_products' => 10000,
             'features' => ['Everything in Growth', 'Multi-outlet', 'Payroll', 'Advanced analytics', 'Priority support']],
        ])->mapWithKeys(fn ($plan) => [
            $plan['slug'] => Plan::firstOrCreate(['slug' => $plan['slug']], $plan),
        ]);

        // ---- demo gate ----
        // Plans always seed (registration needs them). Demo tenants,
        // demo users and phase demo data seed ONLY when SEED_DEMO=true
        // exactly: a production install must never get known-password
        // demo accounts. The live demo therefore needs SEED_DEMO=true
        // set in the Vercel env vars (see README).
        $seedDemo = filter_var(env('SEED_DEMO'), FILTER_VALIDATE_BOOLEAN);

        // ---- super admin ----
        // Seeded for the demo, or in production when the operator sets
        // SUPER_ADMIN_PASSWORD (then re-seeding also rotates it to the
        // env value). Without that env var the fallback password is
        // demo-only and never seeded outside SEED_DEMO.
        $superAdminPassword = env('SUPER_ADMIN_PASSWORD');
        if ($seedDemo || $superAdminPassword) {
            $admin = ['name' => 'JM Super Admin',
                'password' => $superAdminPassword ?: 'password',
                'role' => 'owner', 'is_super_admin' => true];
            $superAdminPassword
                ? User::updateOrCreate(['email' => 'admin@jmcompany.in'], $admin)
                : User::firstOrCreate(['email' => 'admin@jmcompany.in'], $admin);
        }

        if (! $seedDemo) {
            return;
        }

        // ---- demo bakery tenant ----
        $bakery = Tenant::firstOrCreate(['slug' => 'sweet-bakery'], [
            'plan_id' => $plans['growth']->id,
            'name' => 'Sweet Bakery',
            'business_type' => 'bakery',
            'email' => 'demo@jmcompany.in',
            'phone' => '9876543210',
            'address' => 'Station Road', 'city' => 'Morbi',
            'gst_number' => '24ABCDE1234F1Z5',
            'theme_color' => '#4f46e5', 'tax_percent' => 5,
            'setup_completed_at' => now(),
        ]);

        $owner = User::firstOrCreate(
            ['email' => 'demo@jmcompany.in'],
            ['tenant_id' => $bakery->id, 'name' => 'Jatin Rathod',
             'password' => 'password', 'role' => 'owner']
        );

        // a couple of staff so roles screen does not look empty
        foreach ([
            ['name' => 'Priya Manager', 'email' => 'manager@sweetbakery.in', 'role' => 'manager'],
            ['name' => 'Rahul Cashier', 'email' => 'cashier@sweetbakery.in', 'role' => 'cashier'],
        ] as $staff) {
            User::firstOrCreate(['email' => $staff['email']],
                $staff + ['tenant_id' => $bakery->id, 'password' => 'password']);
        }

        if ($bakery->activityLogs()->count() === 0) {
            SampleData::seedFor($bakery);
            $bakery->logActivity('setup', 'Demo bakery workspace created');
            $bakery->logActivity('subscription', 'Upgraded to Growth plan');
        }

        // ---- demo cafe tenant ----
        $cafe = Tenant::firstOrCreate(['slug' => 'brew-cafe'], [
            'plan_id' => $plans['free']->id,
            'name' => 'Brew Cafe',
            'business_type' => 'cafe',
            'email' => 'cafe@jmcompany.in',
            'city' => 'Rajkot',
            'setup_completed_at' => now(),
        ]);

        User::firstOrCreate(
            ['email' => 'cafe@jmcompany.in'],
            ['tenant_id' => $cafe->id, 'name' => 'Cafe Owner',
             'password' => 'password', 'role' => 'owner']
        );

        if ($cafe->activityLogs()->count() === 0) {
            SampleData::seedFor($cafe);
            $cafe->logActivity('setup', 'Demo cafe workspace created');
        }

        // ---- more demo tenants so super admin panel looks alive ----
        // staggered signup dates make the growth chart and recent
        // signups list look real; everything is firstOrCreate so
        // re-running the seeder never duplicates a tenant.
        $demoTenants = [
            ['slug' => 'glow-salon', 'name' => 'Glow Salon & Spa', 'business_type' => 'salon',
             'plan' => 'growth', 'city' => 'Ahmedabad', 'phone' => '9812345670',
             'owner' => 'Sneha Patel', 'email' => 'salon@jmcompany.in', 'days_ago' => 2,
             'theme_color' => '#db2777', 'status' => 'active',
             'staff' => [['name' => 'Kiran Stylist', 'email' => 'stylist@glowsalon.in', 'role' => 'manager']]],
            ['slug' => 'spice-route', 'name' => 'Spice Route Restaurant', 'business_type' => 'restaurant',
             'plan' => 'pro', 'city' => 'Surat', 'phone' => '9825012345',
             'owner' => 'Amit Shah', 'email' => 'restaurant@jmcompany.in', 'days_ago' => 5,
             'theme_color' => '#ea580c', 'status' => 'active',
             'staff' => [
                 ['name' => 'Vikram Manager', 'email' => 'manager@spiceroute.in', 'role' => 'manager'],
                 ['name' => 'Neha Cashier', 'email' => 'cashier@spiceroute.in', 'role' => 'cashier'],
                 ['name' => 'Ramesh Kitchen', 'email' => 'kitchen@spiceroute.in', 'role' => 'kitchen'],
             ]],
            ['slug' => 'care-pharmacy', 'name' => 'Care Pharmacy', 'business_type' => 'pharmacy',
             'plan' => 'pro', 'city' => 'Vadodara', 'phone' => '9909011223',
             'owner' => 'Dr. Meera Desai', 'email' => 'pharmacy@jmcompany.in', 'days_ago' => 9,
             'theme_color' => '#059669', 'status' => 'active',
             'staff' => [['name' => 'Hardik Pharmacist', 'email' => 'staff@carepharmacy.in', 'role' => 'cashier']]],
            ['slug' => 'fresh-kirana', 'name' => 'Fresh Kirana Store', 'business_type' => 'kirana',
             'plan' => 'free', 'city' => 'Morbi', 'phone' => '9427315937',
             'owner' => 'Ramesh Gupta', 'email' => 'kirana@jmcompany.in', 'days_ago' => 12,
             'theme_color' => '#16a34a', 'status' => 'suspended',
             'staff' => []],
        ];

        foreach ($demoTenants as $demo) {
            $tenant = Tenant::firstOrCreate(['slug' => $demo['slug']], [
                'plan_id' => $plans[$demo['plan']]->id,
                'name' => $demo['name'],
                'business_type' => $demo['business_type'],
                'email' => $demo['email'],
                'phone' => $demo['phone'],
                'city' => $demo['city'],
                'theme_color' => $demo['theme_color'],
                'status' => $demo['status'],
                'setup_completed_at' => now()->subDays($demo['days_ago']),
            ]);

            // backdate only on first creation, so growth chart has a slope
            if ($tenant->wasRecentlyCreated) {
                $tenant->forceFill([
                    'created_at' => now()->subDays($demo['days_ago']),
                    'updated_at' => now()->subDays($demo['days_ago']),
                ])->saveQuietly();
            }

            User::firstOrCreate(
                ['email' => $demo['email']],
                ['tenant_id' => $tenant->id, 'name' => $demo['owner'],
                 'password' => 'password', 'role' => 'owner']
            );

            foreach ($demo['staff'] as $staff) {
                User::firstOrCreate(['email' => $staff['email']],
                    $staff + ['tenant_id' => $tenant->id, 'password' => 'password']);
            }

            if ($tenant->activityLogs()->count() === 0) {
                SampleData::seedFor($tenant);
                $tenant->logActivity('setup', "{$demo['name']} workspace created");
                if ($demo['plan'] !== 'free') {
                    $tenant->logActivity('subscription',
                        'Subscribed to ' . $plans[$demo['plan']]->name . ' plan');
                }
                if ($demo['status'] === 'suspended') {
                    $tenant->logActivity('admin', 'Tenant marked suspended by super admin');
                }
            }
        }

        // phase 2: menu, tables, coupons, demo orders
        (new Phase2Seeder)->run();
        // phase 3: customers, invoices, payments, dues, feedback
        (new Phase3Seeder)->run();
        // phase 4: inventory, suppliers, attendance, payroll
        (new Phase4Seeder)->run();
        // phase 5: 30-day order history for reports/analytics
        (new Phase5Seeder)->run();
    }
}
