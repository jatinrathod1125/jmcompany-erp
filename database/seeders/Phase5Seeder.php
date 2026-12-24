<?php

namespace Database\Seeders;

use App\Models\Tenant;
use Illuminate\Database\Seeder;

/**
 * Phase 5 demo data: 30 days of order history so reports and
 * analytics charts look alive on first login. Guarded by the
 * HIST- order prefix, safe to re-run on every cold start.
 */
class Phase5Seeder extends Seeder
{
    public function run(): void
    {
        foreach (['sweet-bakery', 'spice-route', 'brew-cafe'] as $slug) {
            if ($tenant = Tenant::where('slug', $slug)->first()) {
                $this->seedHistory($tenant);
            }
        }
    }

    private function seedHistory(Tenant $tenant): void
    {
        if ($tenant->orders()->where('order_no', 'like', 'HIST-%')->exists()) {
            return;
        }
        $products = $tenant->products()->get();
        $staff = $tenant->users()->get();
        $customers = $tenant->customers()->get();
        if ($products->isEmpty() || $staff->isEmpty()) {
            return;
        }

        // deterministic pseudo-random so demo numbers stay stable
        mt_srand($tenant->id * 1000 + 65);
        $seq = 1;
        for ($day = 29; $day >= 1; $day--) {
            $orderCount = mt_rand(2, 5);
            for ($n = 0; $n < $orderCount; $n++) {
                $items = $products->random(min(mt_rand(1, 3), $products->count()));
                $subtotal = 0;
                $lines = [];
                foreach ($items as $product) {
                    $qty = mt_rand(1, 3);
                    $lineTotal = $product->price * $qty;
                    $subtotal += $lineTotal;
                    $lines[] = [
                        'product_id' => $product->id, 'name' => $product->name,
                        'price' => $product->price, 'qty' => $qty,
                        'tax_percent' => $product->tax_percent ?? 5, 'total' => $lineTotal,
                    ];
                }
                $tax = round($subtotal * 0.05, 2);
                $customer = $customers->isNotEmpty() && mt_rand(0, 1) ? $customers->random() : null;
                $created = now()->subDays($day)->setTime(mt_rand(9, 21), mt_rand(0, 59));

                $order = $tenant->orders()->create([
                    'order_no' => 'HIST-' . str_pad($seq++, 4, '0', STR_PAD_LEFT),
                    'user_id' => $staff->random()->id,
                    'customer_id' => $customer?->id,
                    'customer_name' => $customer?->name ?? 'Walk-in',
                    'type' => ['dine_in', 'takeaway', 'delivery'][mt_rand(0, 2)],
                    'status' => 'completed',
                    'subtotal' => $subtotal, 'discount' => 0, 'tax' => $tax,
                    'total' => $subtotal + $tax,
                    'payment_method' => ['cash', 'upi', 'card'][mt_rand(0, 2)],
                    'paid_amount' => $subtotal + $tax,
                    'completed_at' => $created,
                ]);
                $order->items()->createMany($lines);
                // backdate so reports spread over the month
                $order->forceFill(['created_at' => $created, 'updated_at' => $created])->save();
            }
        }

        $tenant->logActivity('report', '30-day demo sales history ready for reports');
    }
}
