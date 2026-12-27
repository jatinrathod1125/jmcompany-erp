<?php

namespace Database\Seeders;

use App\Models\Plan;
use App\Models\User;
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

        // Demo reset v2: deletes the old six demo tenants and seeds
        // exactly two - Tea Post Cafe + JM Salon (see DemoV2Seeder).
        (new DemoV2Seeder)->run($plans);

        // Pharmacy samples: no-op for the cafe/salon demo tenants;
        // seeds prescriptions + batches only for a pharmacy tenant
        // that has no pharmacy data yet (idempotent).
        (new PharmacySampleSeeder)->run();
        (new SuperAdminSampleSeeder)->run();
        (new SalonSampleSeeder)->run();
    }
}
