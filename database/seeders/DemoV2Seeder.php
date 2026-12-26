<?php

namespace Database\Seeders;

use App\Models\Tenant;
use App\Models\User;
use App\Support\ProductImages;
use App\Support\SampleData;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Demo reset v2 (2026-12-26): the old six demo tenants are deleted
 * completely and replaced by exactly two real-looking demo
 * workspaces - Tea Post Cafe and JM Salon.
 *
 * Safety: this only ever runs when SEED_DEMO=true (checked by
 * DatabaseSeeder before calling us). The wipe is ONE-SHOT and
 * scoped: it runs only when old demo tenants still exist AND the
 * new demo pair is not both present. Once tea-post-cafe and
 * jm-salon both exist, it NEVER wipes again - real tenants created
 * afterwards (e.g. jm-pharmacy) are untouchable. Even when it does
 * run, it deletes only rows belonging to the old demo tenants,
 * never whole tables.
 */
class DemoV2Seeder extends Seeder
{
    public const SLUGS = ['tea-post-cafe', 'jm-salon'];

    /** Pre-v2 demo tenants that the one-shot reset removes. */
    public const OLD_SLUGS = [
        'sweet-bakery', 'brew-cafe', 'glow-salon',
        'spice-route', 'care-pharmacy', 'fresh-kirana',
    ];

    /** @param  \Illuminate\Support\Collection  $plans  keyed by plan slug */
    public function run($plans = null): void
    {
        $plans ??= \App\Models\Plan::all()->keyBy('slug');

        $this->resetIfNeeded();

        $cafe = $this->seedTeaPost($plans);
        $salon = $this->seedJmSalon($plans);

        foreach ([$cafe, $salon] as $tenant) {
            $this->seedCustomers($tenant);
            $this->seedLiveOrders($tenant);
            $this->seedInvoices($tenant);
            $this->seedFeedback($tenant);
        }

        // inventory / suppliers / attendance / payroll for both,
        // then 30 days of order history for reports + analytics
        (new Phase4Seeder)->run();
        (new Phase5Seeder)->run();
    }

    // ---------------------------------------------------------------
    // wipe
    // ---------------------------------------------------------------

    private function resetIfNeeded(): void
    {
        $slugs = Tenant::pluck('slug')->all();

        // Marker: once both new demo tenants exist the reset has
        // already happened - never wipe again, whatever other
        // (real) tenants have been created since.
        if (count(array_intersect(self::SLUGS, $slugs)) === count(self::SLUGS)) {
            return;
        }

        // Only wipe when old demo tenants are actually present.
        // A fresh DB (or one with only real tenants) deletes nothing.
        $oldIds = Tenant::whereIn('slug', self::OLD_SLUGS)->pluck('id')->all();
        if ($oldIds === []) {
            return;
        }

        DB::transaction(function () use ($oldIds) {
            // Scoped delete: only rows of the old demo tenants.
            // Child tables without tenant_id go via their parents.
            $orderIds = Schema::hasTable('orders')
                ? DB::table('orders')->whereIn('tenant_id', $oldIds)->pluck('id')
                : collect();
            $comboIds = Schema::hasTable('combos')
                ? DB::table('combos')->whereIn('tenant_id', $oldIds)->pluck('id')
                : collect();
            $poIds = Schema::hasTable('purchase_orders')
                ? DB::table('purchase_orders')->whereIn('tenant_id', $oldIds)->pluck('id')
                : collect();

            foreach ([
                ['order_items', 'order_id', $orderIds],
                ['combo_items', 'combo_id', $comboIds],
                ['purchase_order_items', 'purchase_order_id', $poIds],
            ] as [$table, $fk, $ids]) {
                if (Schema::hasTable($table) && Schema::hasColumn($table, $fk)) {
                    DB::table($table)->whereIn($fk, $ids)->delete();
                }
            }

            foreach ([
                'credit_notes', 'payments', 'invoices', 'orders',
                'loyalty_transactions', 'feedbacks', 'campaigns',
                'day_closes', 'stock_movements', 'wastage_logs',
                'stock_transfers', 'branch_stocks', 'purchase_orders',
                'suppliers', 'shift_assignments', 'attendances',
                'salary_advances', 'payrolls', 'shifts',
                'recipes', 'product_variants', 'combos', 'addons',
                'coupons', 'dining_tables', 'products', 'categories',
                'customers', 'app_notifications', 'activity_logs',
                'sales_summaries', 'prescriptions', 'product_batches',
            ] as $table) {
                if (Schema::hasTable($table) && Schema::hasColumn($table, 'tenant_id')) {
                    DB::table($table)->whereIn('tenant_id', $oldIds)->delete();
                }
            }

            // only the old demo tenants' users; super admin and
            // every real tenant's users stay
            $emails = User::whereIn('tenant_id', $oldIds)
                ->where('is_super_admin', false)->pluck('email');
            if (Schema::hasTable('password_reset_tokens')) {
                DB::table('password_reset_tokens')->whereIn('email', $emails)->delete();
            }
            User::whereIn('tenant_id', $oldIds)
                ->where('is_super_admin', false)->delete();

            Tenant::whereIn('id', $oldIds)->delete();
        });
    }

    // ---------------------------------------------------------------
    // tenants + people
    // ---------------------------------------------------------------

    private function seedTeaPost($plans): Tenant
    {
        $tenant = Tenant::firstOrCreate(['slug' => 'tea-post-cafe'], [
            'plan_id' => $plans['growth']->id,
            'name' => 'Tea Post Cafe',
            'business_type' => 'cafe',
            'email' => 'cafe@jmcompany.in',
            'phone' => '9876543210',
            'address' => 'Shop 4, Station Road', 'city' => 'Morbi',
            'gst_number' => '24ABCDE1234F1Z5',
            'logo' => 'images/tea-post-logo.svg',
            'theme_color' => '#b45309', 'tax_percent' => 5,
            'status' => 'active',
            'settings' => ['invoice' => [
                'template' => 'modern', 'color' => '#b45309',
                'footer' => 'Thank you! Visit Tea Post Cafe again',
            ]],
            'setup_completed_at' => now()->subDays(20),
        ]);
        $this->backdate($tenant, 20);

        $this->people($tenant, [
            ['Jatin Rathod', 'cafe@jmcompany.in', 'owner'],
            ['Priya Shah', 'manager@teapost.in', 'manager'],
            ['Rahul Patel', 'cashier@teapost.in', 'cashier'],
            ['Kiran Solanki', 'kitchen@teapost.in', 'kitchen'],
        ]);

        $this->menu($tenant, [
            'Chai' => [
                ['Cutting Chai', 20, 'Half-glass strong chai, the Morbi way'],
                ['Masala Chai', 30, 'Ginger, elaichi and lemongrass'],
                ['Adrak Chai', 35, 'Fresh crushed ginger chai'],
                ['Elaichi Chai', 40, 'Cardamom special chai'],
                ['Kulhad Chai', 50, 'Tandoori kulhad smoked chai'],
            ],
            'Coffee' => [
                ['Cappuccino', 120, 'Double shot, frothy milk'],
                ['Cold Coffee', 150, 'Blended with vanilla ice cream'],
                ['Espresso', 90, 'Single origin shot'],
                ['Hot Chocolate', 140, 'Rich cocoa, whipped cream'],
            ],
            'Coolers' => [
                ['Fresh Lime Soda', 60, 'Sweet or salted'],
                ['Virgin Mojito', 110, 'Mint, lime and soda'],
                ['Sweet Lassi', 90, 'Thick Punjabi lassi'],
            ],
            'Snacks' => [
                ['Veg Sandwich', 99, 'Triple layer, mint chutney'],
                ['Cheese Grilled Sandwich', 140, 'Loaded cheese grill'],
                ['Masala Maggi', 80, 'Street-style masala maggi'],
                ['Cheese Maggi', 110, 'Maggi with melted cheese'],
                ['Veg Burger', 90, 'Crispy aloo tikki burger'],
                ['Cheese Burger', 130, 'Cheese slice + house sauce'],
                ['Peri Peri Fries', 110, 'Peri peri dusted fries'],
                ['Veg Puff', 25, 'Flaky veg puff, fresh baked'],
                ['Paneer Roll', 60, 'Spiced paneer frankie roll'],
            ],
            'Desserts' => [
                ['Brownie', 110, 'Warm chocolate brownie'],
                ['Chocolate Pastry', 90, 'Chocolate truffle pastry'],
            ],
        ]);

        // size variants on the hero drinks
        foreach (['Masala Chai' => [['Regular', 30, true], ['Large', 45, false]],
                  'Cold Coffee' => [['Regular', 150, true], ['Large', 190, false]],
                  'Cappuccino' => [['Regular', 120, true], ['Large', 160, false]]] as $name => $variants) {
            $product = $tenant->products()->where('name', $name)->first();
            if ($product && $product->variants()->count() === 0) {
                foreach ($variants as [$vName, $price, $default]) {
                    $product->variants()->create([
                        'tenant_id' => $tenant->id, 'name' => $vName,
                        'price' => $price, 'is_default' => $default,
                    ]);
                }
            }
        }

        foreach ([['Extra Cheese', 40], ['Extra Shot', 30], ['Masala Bun', 20], ['Choco Chips', 25]] as [$n, $p]) {
            $tenant->addons()->firstOrCreate(['name' => $n], ['price' => $p]);
        }

        if ($tenant->combos()->count() === 0) {
            $combo = $tenant->combos()->create([
                'name' => 'Chai Nasto Combo',
                'description' => '2 Masala Chai + Veg Puff + Masala Maggi',
                'price' => 149,
            ]);
            foreach (['Masala Chai' => 2, 'Veg Puff' => 1, 'Masala Maggi' => 1] as $n => $qty) {
                if ($p = $tenant->products()->where('name', $n)->first()) {
                    $combo->items()->create(['product_id' => $p->id, 'qty' => $qty]);
                }
            }
        }

        $this->tables($tenant, 'Table', 8);
        $this->coupons($tenant);
        $this->finish($tenant, 'Tea Post Cafe workspace created');

        return $tenant;
    }

    private function seedJmSalon($plans): Tenant
    {
        $tenant = Tenant::firstOrCreate(['slug' => 'jm-salon'], [
            'plan_id' => $plans['growth']->id,
            'name' => 'JM Salon',
            'business_type' => 'salon',
            'email' => 'salon@jmcompany.in',
            'phone' => '9825012345',
            'address' => '1st Floor, Ravapar Road', 'city' => 'Morbi',
            'gst_number' => '24FGHIJ5678K1Z6',
            'logo' => 'images/jm-salon-logo.svg',
            'theme_color' => '#0f766e', 'tax_percent' => 18,
            'status' => 'active',
            'settings' => ['invoice' => [
                'template' => 'modern', 'color' => '#0f766e',
                'footer' => 'Thank you! Visit JM Salon again',
            ]],
            'setup_completed_at' => now()->subDays(9),
        ]);
        $this->backdate($tenant, 9);

        $this->people($tenant, [
            ['Jatin Rathod', 'salon@jmcompany.in', 'owner'],
            ['Sneha Patel', 'manager@jmsalon.in', 'manager'],
            ['Kiran Stylist', 'stylist@jmsalon.in', 'cashier'],
            ['Meera Desai', 'beautician@jmsalon.in', 'kitchen'],
        ]);

        $this->menu($tenant, [
            'Hair' => [
                ['Hair Cut', 250, 'Cut + wash + styling'],
                ['Kids Hair Cut', 180, 'For kids below 12'],
                ['Beard Trim', 150, 'Shape and trim'],
                ['Beard Styling', 200, 'Beard design + hot towel'],
                ['Hair Spa', 700, 'Deep conditioning spa'],
                ['Hair Color', 1200, 'Ammonia-free color'],
                ['Global Hair Color', 1800, 'Full head global color'],
                ['Keratin Treatment', 3500, 'Frizz-free keratin'],
                ['Smoothening', 3000, 'Permanent smoothening'],
            ],
            'Skin' => [
                ['Facial', 900, 'Hydra glow facial'],
                ['Clean Up', 500, 'Deep clean up'],
                ['De-Tan', 600, 'Tan removal pack'],
                ['Head Massage', 400, '30 min relaxing massage'],
            ],
            'Hands & Feet' => [
                ['Manicure', 500, 'Spa manicure'],
                ['Pedicure', 700, 'Spa pedicure'],
            ],
            'Makeup & Beauty' => [
                ['Bridal Makeup', 8000, 'HD bridal makeup + hairstyle'],
                ['Party Makeup', 1500, 'Party makeup + hairstyle'],
                ['Eyebrow Threading', 60, 'Eyebrow shaping'],
                ['Waxing Full Arms', 400, 'Rica wax, full arms'],
            ],
        ]);

        foreach ([['Hair Wash', 100], ['Hair Styling', 200], ['Beard Oil Massage', 100]] as [$n, $p]) {
            $tenant->addons()->firstOrCreate(['name' => $n], ['price' => $p]);
        }

        if ($tenant->combos()->count() === 0) {
            $combo = $tenant->combos()->create([
                'name' => 'Grooming Combo',
                'description' => 'Hair Cut + Beard Trim + Head Massage',
                'price' => 649,
            ]);
            foreach (['Hair Cut' => 1, 'Beard Trim' => 1, 'Head Massage' => 1] as $n => $qty) {
                if ($p = $tenant->products()->where('name', $n)->first()) {
                    $combo->items()->create(['product_id' => $p->id, 'qty' => $qty]);
                }
            }
        }

        $this->tables($tenant, 'Chair', 5);
        $this->coupons($tenant);
        $this->finish($tenant, 'JM Salon workspace created');

        return $tenant;
    }

    // ---------------------------------------------------------------
    // shared builders
    // ---------------------------------------------------------------

    private function backdate(Tenant $tenant, int $days): void
    {
        if ($tenant->wasRecentlyCreated) {
            $tenant->forceFill([
                'created_at' => now()->subDays($days),
                'updated_at' => now()->subDays($days),
            ])->saveQuietly();
        }
    }

    private function people(Tenant $tenant, array $people): void
    {
        foreach ($people as [$name, $email, $role]) {
            User::firstOrCreate(['email' => $email], [
                'tenant_id' => $tenant->id, 'name' => $name,
                'password' => 'password', 'role' => $role,
            ]);
        }
    }

    private function menu(Tenant $tenant, array $menu): void
    {
        $sort = 1;
        foreach ($menu as $categoryName => $items) {
            $category = $tenant->categories()->firstOrCreate(
                ['name' => $categoryName],
                ['sort_order' => $sort++, 'is_active' => true]
            );
            foreach ($items as $i => [$name, $price, $desc]) {
                $tenant->products()->firstOrCreate(['name' => $name], [
                    'category_id' => $category->id,
                    'description' => $desc,
                    'price' => $price,
                    'cost_price' => round($price * 0.4),
                    'tax_percent' => $tenant->tax_percent,
                    'food_type' => 'veg',
                    'stock_qty' => 40 + ($i * 7) % 60,
                    'unit' => $tenant->business_type === 'salon' ? 'service' : 'pcs',
                    'is_available' => true,
                    'is_featured' => $price >= 140,
                    'image' => ProductImages::for($name),
                ]);
            }
        }
    }

    private function tables(Tenant $tenant, string $label, int $count): void
    {
        if ($tenant->diningTables()->count() > 0) {
            return;
        }
        foreach (range(1, $count) as $i) {
            $tenant->diningTables()->create([
                'name' => "{$label} {$i}",
                'capacity' => $label === 'Chair' ? 1 : [2, 4, 4, 6, 4, 2, 6, 8][$i - 1],
                'status' => $i === 2 ? 'occupied' : ($i === 5 ? 'reserved' : 'free'),
            ]);
        }
    }

    private function coupons(Tenant $tenant): void
    {
        $tenant->coupons()->firstOrCreate(['code' => 'WELCOME10'], [
            'type' => 'percent', 'value' => 10, 'min_order' => 199, 'max_discount' => 150,
        ]);
        $tenant->coupons()->firstOrCreate(['code' => 'FLAT50'], [
            'type' => 'flat', 'value' => 50, 'min_order' => 499,
        ]);
    }

    private function finish(Tenant $tenant, string $message): void
    {
        if ($tenant->activityLogs()->count() === 0) {
            SampleData::seedFor($tenant);
            $tenant->logActivity('setup', $message);
            $tenant->logActivity('subscription', 'Subscribed to Growth plan');
        }
    }

    private function seedCustomers(Tenant $tenant): void
    {
        if ($tenant->customers()->count() >= 6) {
            return;
        }
        $people = [
            ['Priya Shah', '9876543210', 'VIP', 320, 12, 8450, 3],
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
                'name' => $name, 'group_name' => $group,
                'loyalty_points' => $points, 'total_orders' => $orders,
                'total_spent' => $spent,
                'birthday' => now()->addDays($bdayIn)->subYears(24)->toDateString(),
                'tags' => $group === 'VIP' ? 'loyal, weekly' : 'regular-visitor',
                'address' => 'Morbi, Gujarat',
            ]);
            if ($customer->loyaltyTransactions()->count() === 0 && $points > 0) {
                $customer->loyaltyTransactions()->create([
                    'tenant_id' => $tenant->id, 'points' => $points,
                    'reason' => 'Points earned on past orders',
                ]);
            }
        }
    }

    /** Today's live board: cafe orders / salon appointments. */
    private function seedLiveOrders(Tenant $tenant): void
    {
        if ($tenant->orders()->where('order_no', 'like', 'LIVE-%')->exists()) {
            return;
        }
        $products = $tenant->products()->take(8)->get();
        $staff = $tenant->users()->get();
        if ($products->isEmpty()) {
            return;
        }
        $isSalon = $tenant->business_type === 'salon';
        $demo = $isSalon ? [
            ['dine_in', 'preparing', 'Priya Shah', 'upi', 'Appointment 11:30 AM - Hair Spa'],
            ['dine_in', 'pending', 'Rahul Patel', 'cash', 'Appointment 12:00 PM - Hair Cut + Beard'],
            ['takeaway', 'completed', 'Sneha Desai', 'card', 'Walk-in - Facial'],
            ['dine_in', 'ready', 'Amit Joshi', 'upi', 'Appointment 1:00 PM - Keratin consult'],
            ['takeaway', 'completed', 'Kavita Mehta', 'cash', 'Walk-in - Eyebrow + Clean Up'],
        ] : [
            ['dine_in', 'pending', 'Walk-in', 'cash', null],
            ['takeaway', 'preparing', 'Priya Shah', 'upi', null],
            ['delivery', 'ready', 'Amit Patel', 'upi', null],
            ['dine_in', 'served', 'Sneha Desai', 'card', null],
            ['takeaway', 'completed', 'Rahul Mehta', 'cash', null],
        ];

        foreach ($demo as $i => [$type, $status, $customer, $payment, $notes]) {
            $items = $products->slice($i % 4, 2);
            $subtotal = $items->sum(fn ($p) => $p->price * ($isSalon ? 1 : 2));
            $tax = round($subtotal * $tenant->tax_percent / 100, 2);
            $order = $tenant->orders()->create([
                'dining_table_id' => $type === 'dine_in'
                    ? $tenant->diningTables()->skip($i)->first()?->id : null,
                'user_id' => $staff->isNotEmpty() ? $staff[$i % $staff->count()]->id : null,
                'order_no' => 'LIVE-' . (1001 + $i),
                'type' => $type, 'status' => $status,
                'customer_name' => $customer,
                'customer_phone' => '98765' . str_pad($i, 5, '0'),
                'delivery_address' => $type === 'delivery' ? '12, Station Road, Morbi' : null,
                'notes' => $notes,
                'subtotal' => $subtotal, 'tax' => $tax,
                'total' => $subtotal + $tax,
                'payment_method' => $payment,
                'paid_amount' => $subtotal + $tax,
                'kot_no' => 'KOT-' . (1001 + $i),
                'completed_at' => in_array($status, ['served', 'completed']) ? now() : null,
            ]);
            foreach ($items as $p) {
                $qty = $isSalon ? 1 : 2;
                $order->items()->create([
                    'product_id' => $p->id, 'name' => $p->name,
                    'price' => $p->price, 'qty' => $qty,
                    'tax_percent' => $p->tax_percent, 'total' => $p->price * $qty,
                ]);
            }
        }
        $tenant->logActivity('pos', $isSalon ? 'Today appointments loaded' : 'Today orders loaded');
    }

    private function seedInvoices(Tenant $tenant): void
    {
        if ($tenant->invoices()->count() > 0) {
            return;
        }
        $customers = $tenant->customers()->get();
        $products = $tenant->products()->take(4)->get();
        if ($customers->isEmpty() || $products->isEmpty()) {
            return;
        }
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
            $tax = round($subtotal * $tenant->tax_percent / 100, 2);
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
                    'customer_id' => $customer->id, 'amount' => $paid,
                    'method' => ['cash', 'upi', 'card'][$i % 3],
                    'reference' => $i % 3 === 1 ? 'UPI' . (100000 + $i * 137) : null,
                    'notes' => 'Against ' . $invoice->invoice_no,
                ]);
                $payment->forceFill(['created_at' => now()->addDays($daysAgo)])->save();
            }
        }

        $tenant->creditNotes()->create([
            'invoice_id' => $tenant->invoices()->first()->id,
            'credit_no' => 'CN-1001', 'amount' => 100, 'method' => 'upi',
            'reason' => $tenant->business_type === 'salon'
                ? 'Service redo adjustment' : 'Item returned by customer',
        ]);

        $tenant->dayCloses()->firstOrCreate(['date' => now()->subDay()->toDateString()], [
            'orders_count' => 42, 'total_sales' => 9840,
            'cash_sales' => 5120, 'upi_sales' => 3860, 'card_sales' => 860,
            'refunds' => 100, 'expected_cash' => 5120, 'actual_cash' => 5100,
            'difference' => -20, 'notes' => 'Rs.20 short, small change issue',
        ]);
    }

    private function seedFeedback(Tenant $tenant): void
    {
        if ($tenant->feedbacks()->count() === 0) {
            $reviews = $tenant->business_type === 'salon' ? [
                ['Priya Shah', 5, 'Best hair spa in Morbi! Staff is very professional.'],
                ['Rahul Patel', 5, 'Hair cut perfect, no waiting with appointment.'],
                ['Sneha Desai', 4, 'Facial result saras chhe, weekend ma booking pehla karvu pade.'],
                ['Amit Joshi', 5, 'Beard styling ekdam clean. Highly recommended.'],
                ['Kavita Mehta', 4, 'Bridal makeup trial khub gamyu. Price reasonable chhe.'],
            ] : [
                ['Priya Shah', 5, 'Best kulhad chai in Morbi! Cold coffee pan mast chhe.'],
                ['Rahul Patel', 5, 'Quick service, staff is very polite.'],
                ['Sneha Desai', 4, 'Taste is great, weekend ma thodu waiting hoy chhe.'],
                ['Amit Joshi', 5, 'Bulk chai order always on time. Highly recommended.'],
                ['Kavita Mehta', 4, 'Fresh snacks every morning. Price reasonable chhe.'],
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
                'coupon_code' => 'WELCOME10', 'group_name' => null,
                'message' => 'Hello {name}! ' . $tenant->name . ' ma weekend offer. Code {coupon} thi 10% discount melvo. Visit soon!',
                'recipients' => $tenant->customers()->whereNotNull('phone')->count(),
                'status' => 'sent',
            ]);
        }
    }
}
