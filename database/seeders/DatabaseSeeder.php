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

        // ---- super admin ----
        User::firstOrCreate(
            ['email' => 'admin@jmcompany.in'],
            ['name' => 'JM Super Admin', 'password' => 'password',
             'role' => 'owner', 'is_super_admin' => true]
        );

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
    }
}
