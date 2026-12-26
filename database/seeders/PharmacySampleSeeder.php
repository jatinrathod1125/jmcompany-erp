<?php

namespace Database\Seeders;

use App\Models\Tenant;
use App\Support\SampleData;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Sample prescriptions + product batches for pharmacy tenants.
 *
 * The demo workspaces (Tea Post Cafe, JM Salon) are not pharmacies,
 * so this seeds nothing for them. It runs after DemoV2Seeder in
 * DatabaseSeeder (i.e. only under SEED_DEMO=true) and can also be
 * run on its own: php artisan db:seed --class=PharmacySampleSeeder
 *
 * Idempotent and non-destructive: a pharmacy tenant is seeded only
 * while it has no prescriptions AND no batches yet, in one
 * transaction - re-running never duplicates rows and a real
 * pharmacy's own data is never topped up with samples.
 */
class PharmacySampleSeeder extends Seeder
{
    public function run(): void
    {
        if (! Schema::hasTable('prescriptions') || ! Schema::hasTable('product_batches')) {
            return; // pharmacy migration not run yet on this overlay
        }

        Tenant::where('business_type', 'pharmacy')->each(function (Tenant $tenant) {
            if ($tenant->prescriptions()->exists() || $tenant->productBatches()->exists()) {
                return; // already has pharmacy data - leave it alone
            }

            DB::transaction(fn () => $this->seedTenant($tenant));
        });
    }

    private function seedTenant(Tenant $tenant): void
    {
        $products = $this->products($tenant);
        $batches = $this->batches($tenant, $products);
        $owner = $tenant->users()->where('role', 'owner')->first();

        // [patient, phone, age, gender, doctor, days ago, status]
        $rows = [
            ['Ramesh Patel', '9876501234', 52, 'male', 'Dr. Meera Shah', 0, 'pending'],
            ['Sunita Desai', '9876505678', 34, 'female', 'Dr. Arvind Joshi', 1, 'ready'],
            ['Kiran Solanki', '9876509012', 61, 'male', 'Dr. Meera Shah', 2, 'dispensed'],
        ];

        foreach ($rows as $i => [$name, $phone, $age, $gender, $doctor, $daysAgo, $status]) {
            $customer = $tenant->customers()->firstOrCreate(
                ['phone' => $phone],
                ['name' => $name, 'group_name' => 'Regular']
            );

            $prescription = $tenant->prescriptions()->create([
                'customer_id' => $customer->id,
                'user_id' => $owner?->id,
                'prescription_no' => 'RX-' . (1001 + $i),
                'patient_name' => $name,
                'patient_phone' => $phone,
                'patient_age' => $age,
                'patient_gender' => $gender,
                'doctor_name' => $doctor,
                'prescribed_on' => now()->subDays($daysAgo)->toDateString(),
                'status' => $status,
                'dispensed_at' => $status === 'dispensed'
                    ? now()->subDays($daysAgo)->setTime(11, 30) : null,
            ]);

            // two medicine lines each, from in-date batches (FEFO);
            // batch qty below is the on-hand figure after dispensing
            foreach ([0, 1] as $line) {
                $product = $products[($i + $line) % $products->count()];
                $batch = $batches->first(fn ($b) => $b->product_id === $product->id
                    && ! $b->is_expired);
                $prescription->items()->create([
                    'tenant_id' => $tenant->id,
                    'product_id' => $product->id,
                    'product_batch_id' => $batch?->id,
                    'name' => $product->name,
                    'dosage' => $line === 0 ? '1-0-1 after food' : '0-0-1 at night',
                    'duration_days' => $line === 0 ? 5 : 10,
                    'qty' => $line === 0 ? 2 : 1,
                    'unit' => $product->unit,
                    'price' => $batch?->mrp ?: $product->price,
                ]);
            }
        }
    }

    /** Existing products, or the pharmacy starter list if none yet. */
    private function products(Tenant $tenant)
    {
        $products = $tenant->products()->orderBy('id')->take(5)->get();
        if ($products->isNotEmpty()) {
            return $products;
        }

        $category = $tenant->categories()->firstOrCreate(
            ['name' => 'Medicines'],
            ['sort_order' => 1, 'is_active' => true]
        );

        return collect(SampleData::menuFor('pharmacy'))->map(fn ($row) =>
            $tenant->products()->create([
                'category_id' => $category->id,
                'name' => $row['name'],
                'price' => $row['price'],
                'cost_price' => round($row['price'] * 0.65, 2),
                'tax_percent' => $tenant->tax_percent,
                'food_type' => 'na',
                'stock_qty' => 50,
                'unit' => 'strip',
                'low_stock_alert' => 8,
                'is_available' => true,
            ]));
    }

    /**
     * One batch per product with a spread of expiry dates, so the
     * computed alerts have something to show: one expired, two
     * expiring soon (20 / 60 days), the rest healthy.
     */
    private function batches(Tenant $tenant, $products)
    {
        $supplier = $tenant->suppliers()->first();
        $expiryOffsets = [-10, 20, 60, 180, 365];

        return $products->values()->map(function ($product, $i) use ($tenant, $supplier, $expiryOffsets) {
            return $tenant->productBatches()->create([
                'product_id' => $product->id,
                'supplier_id' => $supplier?->id,
                'batch_no' => 'SMP-' . now()->format('y') . str_pad($i + 1, 2, '0', STR_PAD_LEFT),
                'mfg_date' => now()->subMonths(8)->toDateString(),
                'expiry_date' => now()->addDays($expiryOffsets[$i % count($expiryOffsets)])->toDateString(),
                'qty' => 40 - ($i * 5),
                'mrp' => $product->price,
                'cost_price' => $product->cost_price ?: round($product->price * 0.65, 2),
            ]);
        });
    }
}
