<?php

namespace App\Support;

use App\Models\Tenant;

/**
 * Starter sample data per business type, created by the setup wizard so
 * a new tenant never opens an empty dashboard. Product rows are stored
 * in tenant settings until the Products module (phase 2) gets its table.
 */
class SampleData
{
    public static function menuFor(string $type): array
    {
        return match ($type) {
            'cafe' => [
                ['name' => 'Cappuccino', 'price' => 120], ['name' => 'Cold Coffee', 'price' => 150],
                ['name' => 'Veg Sandwich', 'price' => 99], ['name' => 'Masala Maggi', 'price' => 80],
                ['name' => 'Brownie', 'price' => 110],
            ],
            'restaurant' => [
                ['name' => 'Paneer Butter Masala', 'price' => 280], ['name' => 'Dal Tadka', 'price' => 190],
                ['name' => 'Butter Naan', 'price' => 50], ['name' => 'Veg Biryani', 'price' => 220],
                ['name' => 'Gulab Jamun (4 pc)', 'price' => 90],
            ],
            'salon' => [
                ['name' => 'Hair Cut', 'price' => 200], ['name' => 'Beard Trim', 'price' => 100],
                ['name' => 'Hair Spa', 'price' => 600], ['name' => 'Facial', 'price' => 800],
                ['name' => 'Hair Color', 'price' => 1200],
            ],
            'kirana' => [
                ['name' => 'Tata Salt 1kg', 'price' => 28], ['name' => 'Sugar 1kg', 'price' => 45],
                ['name' => 'Wheat Flour 5kg', 'price' => 210], ['name' => 'Amul Milk 500ml', 'price' => 27],
                ['name' => 'Parle-G Biscuit', 'price' => 10],
            ],
            'pharmacy' => [
                ['name' => 'Paracetamol 500mg', 'price' => 30], ['name' => 'Vitamin C Tablets', 'price' => 180],
                ['name' => 'Cough Syrup 100ml', 'price' => 95], ['name' => 'Band-Aid (10 pc)', 'price' => 40],
                ['name' => 'Hand Sanitizer', 'price' => 60],
            ],
            default => [ // bakery
                ['name' => 'Chocolate Cake 500g', 'price' => 450], ['name' => 'Veg Puff', 'price' => 25],
                ['name' => 'Butter Croissant', 'price' => 80], ['name' => 'Paneer Roll', 'price' => 60],
                ['name' => 'Birthday Cake 1kg', 'price' => 850],
            ],
        };
    }

    public static function seedFor(Tenant $tenant): void
    {
        $settings = $tenant->settings ?? [];
        $settings['sample_products'] = self::menuFor($tenant->business_type);
        $tenant->update(['settings' => $settings]);

        // last 7 days sales so dashboard chart looks alive from day one
        for ($i = 6; $i >= 0; $i--) {
            $tenant->salesSummaries()->firstOrCreate(
                ['date' => now()->subDays($i)->toDateString()],
                ['amount' => rand(4200, 11800), 'orders' => rand(35, 95)]
            );
        }
    }
}
