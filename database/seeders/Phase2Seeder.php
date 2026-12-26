<?php

namespace Database\Seeders;

use App\Models\Tenant;
use Illuminate\Database\Seeder;

/**
 * Phase 2 demo data: menu, tables, coupons and live kitchen orders.
 * Everything is firstOrCreate / count-checked, so re-running the
 * seeder on every cold start never duplicates rows.
 */
/** DEPRECATED demo v2: superseded by DemoV2Seeder, not called by DatabaseSeeder. */
class Phase2Seeder extends Seeder
{
    public function run(): void
    {
        foreach (Tenant::all() as $tenant) {
            $this->seedMenu($tenant);
            $this->seedTablesAndCoupons($tenant);
        }

        // live kitchen board only for the main demo bakery + restaurant
        foreach (['tea-post-cafe', 'jm-salon'] as $slug) {
            if ($tenant = Tenant::where('slug', $slug)->first()) {
                $this->seedOrders($tenant);
            }
        }
    }

    private function seedMenu(Tenant $tenant): void
    {
        $menus = [
            'bakery' => [
                'Cakes 🎂' => [['Chocolate Truffle Cake', 550], ['Black Forest Cake', 650], ['Red Velvet Pastry', 90], ['Pineapple Pastry', 80]],
                'Snacks 🥐' => [['Veg Puff', 25], ['Paneer Roll', 60], ['Butter Croissant', 80], ['Chicken Puff', 45, 'non_veg']],
                'Drinks ☕' => [['Cold Coffee', 120], ['Masala Chai', 30], ['Fresh Lime Soda', 60]],
            ],
            'cafe' => [
                'Coffee ☕' => [['Cappuccino', 120], ['Cold Coffee', 150], ['Espresso', 90]],
                'Food 🥪' => [['Veg Sandwich', 99], ['Masala Maggi', 80], ['Brownie', 110]],
            ],
            'restaurant' => [
                'Main Course 🍛' => [['Paneer Butter Masala', 280], ['Dal Tadka', 190], ['Veg Biryani', 220]],
                'Breads 🫓' => [['Butter Naan', 50], ['Tandoori Roti', 30]],
                'Desserts 🍮' => [['Gulab Jamun (4 pc)', 90]],
            ],
            'salon' => [
                'Hair 💇' => [['Hair Cut', 200], ['Beard Trim', 100], ['Hair Spa', 600]],
                'Skin ✨' => [['Facial', 800], ['Clean Up', 400]],
            ],
            'kirana' => [
                'Grocery 🛒' => [['Tata Salt 1kg', 28], ['Sugar 1kg', 45], ['Wheat Flour 5kg', 210]],
                'Daily 🥛' => [['Amul Milk 500ml', 27], ['Parle-G Biscuit', 10]],
            ],
            'pharmacy' => [
                'Medicine 💊' => [['Paracetamol 500mg', 30], ['Cough Syrup 100ml', 95]],
                'Care 🧴' => [['Vitamin C Tablets', 180], ['Hand Sanitizer', 60]],
            ],
        ];

        $menu = $menus[$tenant->business_type] ?? $menus['bakery'];
        $sort = 1;

        foreach ($menu as $categoryName => $items) {
            [$name, $icon] = array_pad(explode(' ', $categoryName, 2), 2, null);
            // category names above are "Cakes 🎂" - split icon off the end
            $parts = explode(' ', $categoryName);
            $icon = array_pop($parts);
            $name = implode(' ', $parts);

            $category = $tenant->categories()->firstOrCreate(
                ['name' => $name],
                ['icon' => $icon, 'sort_order' => $sort++]
            );

            foreach ($items as $item) {
                $tenant->products()->firstOrCreate(
                    ['name' => $item[0]],
                    [
                        'category_id' => $category->id,
                        'price' => $item[1],
                        'cost_price' => round($item[1] * 0.45),
                        'tax_percent' => $tenant->tax_percent,
                        'food_type' => $item[2] ?? 'veg',
                        'stock_qty' => rand(8, 60),
                        'is_available' => true,
                        'is_featured' => $item[1] >= 200,
                        'image' => \App\Support\ProductImages::for($item[0]),
                    ]
                );
            }
        }

        // variants + add-ons + combo + recipe for the bakery demo
        if ($tenant->slug === 'tea-post-cafe') {
            $cake = $tenant->products()->where('name', 'Chocolate Truffle Cake')->first();
            if ($cake && $cake->variants()->count() === 0) {
                $cake->variants()->createMany([
                    ['tenant_id' => $tenant->id, 'name' => '500g', 'price' => 550, 'is_default' => true],
                    ['tenant_id' => $tenant->id, 'name' => '1kg', 'price' => 999],
                    ['tenant_id' => $tenant->id, 'name' => '2kg', 'price' => 1849],
                ]);
                $cake->recipe()->create([
                    'tenant_id' => $tenant->id,
                    'ingredients' => [
                        ['name' => 'Flour', 'qty' => '250', 'unit' => 'g', 'cost' => 18],
                        ['name' => 'Cocoa powder', 'qty' => '60', 'unit' => 'g', 'cost' => 45],
                        ['name' => 'Dark chocolate', 'qty' => '200', 'unit' => 'g', 'cost' => 110],
                        ['name' => 'Cream', 'qty' => '200', 'unit' => 'ml', 'cost' => 55],
                        ['name' => 'Sugar', 'qty' => '180', 'unit' => 'g', 'cost' => 12],
                    ],
                    'notes' => 'Bake at 180°C for 35 min. Chill before frosting.',
                ]);
            }

            foreach ([['Extra Cheese', 40], ['Gift Wrap', 50], ['Birthday Candle', 30], ['Message on Cake', 0]] as [$n, $p]) {
                $tenant->addons()->firstOrCreate(['name' => $n], ['price' => $p]);
            }

            if ($tenant->combos()->count() === 0 && $cake) {
                $combo = $tenant->combos()->create([
                    'name' => 'Birthday Party Combo',
                    'description' => 'Cake + snacks + drinks for 4',
                    'price' => 799,
                ]);
                foreach (['Chocolate Truffle Cake' => 1, 'Veg Puff' => 4, 'Cold Coffee' => 4] as $n => $qty) {
                    if ($p = $tenant->products()->where('name', $n)->first()) {
                        $combo->items()->create(['product_id' => $p->id, 'qty' => $qty]);
                    }
                }
            }
        }
    }

    private function seedTablesAndCoupons(Tenant $tenant): void
    {
        if ($tenant->diningTables()->count() === 0) {
            foreach (range(1, 6) as $i) {
                $tenant->diningTables()->create([
                    'name' => "Table {$i}",
                    'capacity' => [2, 4, 4, 6, 4, 8][$i - 1],
                    'status' => $i === 2 ? 'occupied' : ($i === 5 ? 'reserved' : 'free'),
                ]);
            }
        }

        $tenant->coupons()->firstOrCreate(['code' => 'WELCOME10'], [
            'type' => 'percent', 'value' => 10, 'min_order' => 199, 'max_discount' => 150,
        ]);
        $tenant->coupons()->firstOrCreate(['code' => 'FLAT50'], [
            'type' => 'flat', 'value' => 50, 'min_order' => 499,
        ]);
    }

    private function seedOrders(Tenant $tenant): void
    {
        if ($tenant->orders()->count() > 0) return;

        $products = $tenant->products()->take(6)->get();
        if ($products->isEmpty()) return;

        $demo = [
            // type, status, customer, payment
            ['dine_in', 'pending', 'Walk-in', 'cash'],
            ['takeaway', 'preparing', 'Priya Shah', 'upi'],
            ['delivery', 'ready', 'Amit Patel', 'upi'],
            ['dine_in', 'served', 'Sneha Desai', 'card'],
            ['takeaway', 'completed', 'Rahul Mehta', 'cash'],
        ];

        foreach ($demo as $i => [$type, $status, $customer, $payment]) {
            $items = $products->random(min(3, $products->count()));
            $subtotal = $items->sum(fn ($p) => $p->price * 2);
            $tax = round($subtotal * $tenant->tax_percent / 100, 2);
            $seq = 1001 + $i;

            $order = $tenant->orders()->create([
                'dining_table_id' => $type === 'dine_in'
                    ? $tenant->diningTables()->skip($i)->first()?->id : null,
                'order_no' => strtoupper(substr($tenant->slug, 0, 2)) . '-' . $seq,
                'type' => $type,
                'status' => $status,
                'customer_name' => $customer,
                'customer_phone' => '98765' . str_pad($i, 5, '0'),
                'delivery_address' => $type === 'delivery' ? '12, MG Road, ' . $tenant->city : null,
                'subtotal' => $subtotal,
                'tax' => $tax,
                'total' => $subtotal + $tax,
                'payment_method' => $payment,
                'paid_amount' => $subtotal + $tax,
                'kot_no' => 'KOT-' . $seq,
                'completed_at' => in_array($status, ['served', 'completed']) ? now() : null,
            ]);

            foreach ($items as $p) {
                $order->items()->create([
                    'product_id' => $p->id, 'name' => $p->name,
                    'price' => $p->price, 'qty' => 2,
                    'tax_percent' => $p->tax_percent, 'total' => $p->price * 2,
                ]);
            }
        }

        $tenant->logActivity('pos', 'Phase 2 demo orders loaded');
    }
}
