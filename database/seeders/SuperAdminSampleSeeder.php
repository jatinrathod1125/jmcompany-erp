<?php
namespace Database\Seeders;

use App\Models\Announcement;
use App\Models\Lead;
use App\Models\PlatformCoupon;
use App\Models\PlatformSetting;
use App\Models\SubscriptionPayment;
use App\Models\Tenant;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/** Sample super-admin data (demo only, called inside SEED_DEMO gate).
 *  Idempotent: every block checks emptiness first, real tenants are
 *  never touched beyond reading their plan for a billing row. */
class SuperAdminSampleSeeder extends Seeder
{
    public function run(): void
    {
        PlatformSetting::firstOrCreate(['key' => 'support_email'], ['value' => 'support@jmcompany.in']);
        PlatformSetting::firstOrCreate(['key' => 'platform_name'], ['value' => 'JM Company']);
        PlatformSetting::firstOrCreate(['key' => 'maintenance_mode'], ['value' => '0']);

        if (SubscriptionPayment::count() === 0) {
            foreach (Tenant::with('plan')->get() as $tenant) {
                if (! $tenant->plan || $tenant->plan->price <= 0) continue;
                SubscriptionPayment::create([
                    'tenant_id' => $tenant->id, 'plan_id' => $tenant->plan_id,
                    'amount' => $tenant->plan->price, 'status' => 'paid', 'method' => 'demo',
                    'reference' => 'DEMO-' . strtoupper(Str::random(10)),
                    'period_start' => now()->startOfMonth()->toDateString(),
                    'period_end' => now()->startOfMonth()->addMonth()->toDateString(),
                    'paid_at' => now()->startOfMonth()->addDays(2),
                    'notes' => 'Demo checkout (no real payment)',
                ]);
            }
            // one failed + one refunded so Billing filters show real states
            $any = Tenant::with('plan')->whereHas('plan', fn ($q) => $q->where('price', '>', 0))->first();
            if ($any) {
                SubscriptionPayment::create([
                    'tenant_id' => $any->id, 'plan_id' => $any->plan_id,
                    'amount' => $any->plan->price, 'status' => 'failed', 'method' => 'upi',
                    'reference' => 'UPI-' . strtoupper(Str::random(10)),
                    'notes' => 'UPI collect request expired (sample)',
                ]);
                SubscriptionPayment::create([
                    'tenant_id' => $any->id, 'plan_id' => $any->plan_id,
                    'amount' => $any->plan->price, 'status' => 'refunded', 'method' => 'card',
                    'reference' => 'CARD-' . strtoupper(Str::random(10)),
                    'paid_at' => now()->subDays(20), 'refunded_at' => now()->subDays(18),
                    'notes' => 'Duplicate payment refunded (sample)',
                ]);
            }
        }

        if (Lead::count() === 0) {
            foreach ([
                ['name' => 'Rameshbhai Patel', 'business_name' => 'Shree Bakery', 'phone' => '9876543210',
                 'business_type' => 'bakery', 'city' => 'Morbi', 'status' => 'new',
                 'message' => 'Billing software joie chhe, demo apo.'],
                ['name' => 'Priya Shah', 'business_name' => 'Glow Studio', 'phone' => '9825012345',
                 'business_type' => 'salon', 'city' => 'Rajkot', 'status' => 'contacted',
                 'message' => 'Appointment ane package mate.'],
                ['name' => 'Amit Desai', 'business_name' => 'City Medical', 'phone' => '9909911223',
                 'business_type' => 'pharmacy', 'city' => 'Wankaner', 'status' => 'demo_done',
                 'message' => 'Expiry alert feature game chhe.'],
            ] as $lead) {
                Lead::create($lead + ['source' => 'landing']);
            }
        }

        if (Announcement::count() === 0) {
            Announcement::create([
                'title' => 'New: Prescriptions & Expiry tracking for pharmacies',
                'body' => 'Pharmacy workspaces now have Prescriptions and Expiry / Batch modules in the sidebar.',
                'audience' => 'business_type', 'audience_value' => 'pharmacy',
                'starts_at' => now(), 'ends_at' => now()->addDays(30), 'is_active' => true,
            ]);
            Announcement::create([
                'title' => 'Welcome to JM Company',
                'body' => 'Need help setting up? Reply to support@jmcompany.in and we will call you back.',
                'audience' => 'all', 'starts_at' => now(), 'ends_at' => now()->addDays(60), 'is_active' => true,
            ]);
        }

        PlatformCoupon::firstOrCreate(['code' => 'WELCOME20'], [
            'type' => 'percent', 'value' => 20, 'max_uses' => 100,
            'expires_at' => now()->addMonths(3)->toDateString(), 'is_active' => true,
        ]);
        PlatformCoupon::firstOrCreate(['code' => 'PRO200'], [
            'type' => 'flat', 'value' => 200, 'plan_slug' => 'pro', 'max_uses' => 50,
            'expires_at' => now()->addMonths(2)->toDateString(), 'is_active' => true,
        ]);
    }
}
