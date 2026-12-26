<?php

namespace Database\Seeders;

use App\Models\Tenant;
use Illuminate\Database\Seeder;

/**
 * Phase 3 demo data: customers, invoices, payments, dues, feedback.
 * Count-checked everywhere, so cold-start re-seed never duplicates.
 */
/** DEPRECATED demo v2: superseded by DemoV2Seeder, not called by DatabaseSeeder. */
class Phase3Seeder extends Seeder
{
    public function run(): void
    {
        foreach (Tenant::all() as $tenant) {
            $this->seedCustomers($tenant);
        }

        // rich invoice/payment story for the main demo tenants
        foreach (['tea-post-cafe', 'jm-salon'] as $slug) {
            if ($tenant = Tenant::where('slug', $slug)->first()) {
                $this->seedInvoicesAndPayments($tenant);
                $this->seedFeedbackAndCampaign($tenant);
            }
        }
    }

    private function seedCustomers(Tenant $tenant): void
    {
        if ($tenant->customers()->count() >= 6) {
            return;
        }

        $people = [
            ['Priya Shah', '9876543210', 'VIP', 320, 12, 8450, 3],      // birthday in 3 days
            ['Rahul Patel', '9825012345', 'Regular', 140, 8, 4320, 9],
            ['Sneha Desai', '9898011223', 'VIP', 510, 18, 12800, 16],
            ['Amit Joshi', '9723456780', 'Wholesale', 90, 22, 25600, 45],
            ['Kavita Mehta', '9913012456', 'Regular', 65, 5, 2140, 6],
            ['Viral Trivedi', '9426013579', 'Student', 40, 7, 1680, 22],
            ['Neha Rana', '9879054321', 'Regular', 180, 10, 5630, 12],
            ['Hardik Solanki', '9909912345', 'VIP', 275, 14, 9870, 28],
        ];

        foreach ($people as [$name, $phone, $group, $points, $orders, $spent, $bdayIn]) {
            $customer = $tenant->customers()->firstOrCreate(['phone' => $phone], [
                'name' => $name,
                'group_name' => $group,
                'loyalty_points' => $points,
                'total_orders' => $orders,
                'total_spent' => $spent,
                'birthday' => now()->addDays($bdayIn)->subYears(24)->toDateString(),
                'tags' => $group === 'VIP' ? 'loyal, weekly' : 'regular-visitor',
                'address' => $tenant->city . ', Gujarat',
            ]);

            if ($customer->loyaltyTransactions()->count() === 0 && $points > 0) {
                $customer->loyaltyTransactions()->create([
                    'tenant_id' => $tenant->id,
                    'points' => $points,
                    'reason' => 'Points earned on past orders',
                ]);
            }
        }
    }

    private function seedInvoicesAndPayments(Tenant $tenant): void
    {
        if ($tenant->invoices()->count() > 0) {
            return;
        }

        $customers = $tenant->customers()->get();
        $products = $tenant->products()->take(4)->get();
        if ($customers->isEmpty() || $products->isEmpty()) {
            return;
        }

        // 6 invoices: paid, partial (due), unpaid (overdue) mix
        $plans = [
            ['paid', 1.0, -6], ['paid', 1.0, -4], ['partial', 0.5, -3],
            ['unpaid', 0.0, -2], ['paid', 1.0, -1], ['partial', 0.4, 0],
        ];

        foreach ($plans as $i => [$status, $paidRatio, $daysAgo]) {
            $customer = $customers[$i % $customers->count()];
            $items = $products->take(2 + ($i % 2))->map(fn ($p) => [
                'name' => $p->name, 'qty' => 1 + ($i % 2),
                'price' => (float) $p->price, 'tax_percent' => (float) $p->tax_percent,
                'total' => round($p->price * (1 + ($i % 2)), 2),
            ])->values();
            $subtotal = $items->sum('total');
            $tax = round($subtotal * 0.05, 2);
            $total = round($subtotal + $tax, 2);
            $paid = round($total * $paidRatio, 2);

            $invoice = $tenant->invoices()->create([
                'customer_id' => $customer->id,
                'invoice_no' => 'INV-' . (1001 + $i),
                'customer_name' => $customer->name,
                'customer_phone' => $customer->phone,
                'items' => $items->all(),
                'subtotal' => $subtotal, 'tax' => $tax, 'total' => $total,
                'paid_amount' => $paid, 'status' => $status,
                'due_date' => $status === 'paid' ? null : now()->addDays($i - 2)->toDateString(),
            ]);
            $invoice->forceFill(['created_at' => now()->addDays($daysAgo)])->save();

            if ($paid > 0) {
                $payment = $tenant->payments()->create([
                    'customer_id' => $customer->id,
                    'amount' => $paid,
                    'method' => ['cash', 'upi', 'card'][$i % 3],
                    'reference' => $i % 3 === 1 ? 'UPI' . random_int(100000, 999999) : null,
                    'notes' => 'Against ' . $invoice->invoice_no,
                ]);
                $payment->forceFill(['created_at' => now()->addDays($daysAgo)])->save();
            }
        }

        // one credit note so refunds page is alive
        $first = $tenant->invoices()->first();
        $tenant->creditNotes()->create([
            'invoice_id' => $first->id,
            'credit_no' => 'CN-1001',
            'amount' => 100,
            'method' => 'upi',
            'reason' => 'Item returned by customer',
        ]);

        // yesterday day close
        $tenant->dayCloses()->firstOrCreate(['date' => now()->subDay()->toDateString()], [
            'orders_count' => 42, 'total_sales' => 9840,
            'cash_sales' => 5120, 'upi_sales' => 3860, 'card_sales' => 860,
            'refunds' => 100, 'expected_cash' => 5120, 'actual_cash' => 5100,
            'difference' => -20, 'notes' => '₹20 short, small change issue',
        ]);
    }

    private function seedFeedbackAndCampaign(Tenant $tenant): void
    {
        if ($tenant->feedbacks()->count() === 0) {
            $reviews = [
                ['Priya Shah', 5, 'Best cake in Morbi! Chocolate truffle is amazing 🎂'],
                ['Rahul Patel', 5, 'Quick service, staff is very polite.'],
                ['Sneha Desai', 4, 'Taste is great, weekend ma thodu waiting hoy chhe.'],
                ['Amit Joshi', 5, 'Wholesale order always on time. Highly recommended.'],
                ['Kavita Mehta', 4, 'Fresh items every morning. Price reasonable chhe.'],
            ];
            foreach ($reviews as [$name, $rating, $message]) {
                $tenant->feedbacks()->create([
                    'name' => $name, 'rating' => $rating, 'message' => $message,
                    'is_read' => $rating === 5,
                ]);
            }
        }

        if ($tenant->campaigns()->count() === 0) {
            $tenant->campaigns()->create([
                'title' => 'Weekend Special Offer',
                'coupon_code' => 'WELCOME10',
                'group_name' => null,
                'message' => 'Hello {name}! ' . $tenant->name . ' ma weekend offer 🎉 Code {coupon} thi 10% discount melvo. Visit soon!',
                'recipients' => $tenant->customers()->whereNotNull('phone')->count(),
                'status' => 'sent',
            ]);
        }
    }
}
