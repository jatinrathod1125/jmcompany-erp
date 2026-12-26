<?php

namespace Tests\Feature;

use App\Models\SalesSummary;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PerformanceTest extends TestCase
{
    use RefreshDatabase;

    protected Tenant $tenant;

    protected User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->tenant = Tenant::where('slug', 'sweet-bakery')->firstOrFail();
        $this->owner = User::where('email', 'demo@jmcompany.in')->firstOrFail();
    }

    private function makeOrder(string $status, float $total, $createdAt): void
    {
        $order = $this->tenant->orders()->create([
            'order_no' => 'PERF-' . uniqid(),
            'type' => 'takeaway',
            'status' => $status,
            'total' => $total,
        ]);
        $order->forceFill(['created_at' => $createdAt, 'updated_at' => $createdAt])->save();
    }

    public function test_dashboard_uses_real_orders_not_sales_summary_sample(): void
    {
        // Wipe seeded orders, then plant a huge fake summary row:
        // the dashboard must ignore it and report only real bills.
        $this->tenant->orders()->delete();
        SalesSummary::updateOrCreate(
            ['tenant_id' => $this->tenant->id, 'date' => today()->toDateString()],
            ['amount' => 99999, 'orders' => 777]
        );

        $this->makeOrder('completed', 1234, now());
        $this->makeOrder('completed', 500, now()->subDay());
        $this->makeOrder('cancelled', 9999, now());
        $this->makeOrder('held', 8888, now());

        $response = $this->actingAs($this->owner)->get('/sweet-bakery/dashboard')->assertOk();

        $response->assertViewHas('todaySales', fn ($v) => (float) $v === 1234.0);
        $response->assertViewHas('todayOrders', 1);
        $response->assertViewHas('weekSales', fn ($v) => (float) $v === 1734.0);
        $response->assertViewHas('chartData', function ($data) {
            $data = collect($data)->map(fn ($v) => (float) $v)->values();

            return $data->count() === 7
                && $data[6] === 1234.0   // today, real order only
                && $data[5] === 500.0;   // yesterday
        });
        $response->assertViewHas('chartLabels', fn ($labels) => count($labels) === 7);
        $response->assertDontSee('99,999');
    }

    public function test_dashboard_with_no_orders_shows_zeroes(): void
    {
        $this->tenant->orders()->delete();

        $this->actingAs($this->owner)->get('/sweet-bakery/dashboard')->assertOk()
            ->assertViewHas('todaySales', fn ($v) => (float) $v === 0.0)
            ->assertViewHas('todayOrders', 0)
            ->assertViewHas('weekSales', fn ($v) => (float) $v === 0.0);
    }

    public function test_performance_indexes_migration_exists_and_applies(): void
    {
        $this->assertFileExists(database_path(
            'migrations/2026_12_26_000010_add_performance_indexes.php'
        ));

        // RefreshDatabase ran the migration against SQLite.
        foreach ([
            ['orders', 'perf_orders_tenant_status_created_idx'],
            ['orders', 'perf_orders_tenant_created_idx'],
            ['invoices', 'perf_invoices_tenant_status_created_idx'],
            ['products', 'perf_products_tenant_category_idx'],
            ['customers', 'perf_customers_tenant_phone_idx'],
            ['payments', 'perf_payments_tenant_created_idx'],
            ['order_items', 'perf_order_items_order_idx'],
            ['app_notifications', 'perf_notifications_tenant_read_created_idx'],
        ] as [$table, $index]) {
            $this->assertTrue(Schema::hasIndex($table, $index), "Missing index {$index} on {$table}");
        }
    }

    public function test_landing_plans_modules_and_demo_tenants_are_cached(): void
    {
        Cache::flush();

        $this->get('/')->assertOk();

        $this->assertTrue(Cache::has('jm.plans.all'));
        $this->assertTrue(Cache::has('jm.landing.demo_tenants'));
        $this->assertTrue(Cache::has('jm.modules.groups.v1'));
    }

    public function test_main_lists_are_paginated(): void
    {
        $this->actingAs($this->owner)->get('/sweet-bakery/customers')->assertOk()
            ->assertViewHas('customers', fn ($v) => $v instanceof LengthAwarePaginator);

        $this->actingAs($this->owner)->get('/sweet-bakery/products')->assertOk()
            ->assertViewHas('products', fn ($v) => $v instanceof LengthAwarePaginator);

        $this->actingAs($this->owner)->get('/sweet-bakery/notifications')->assertOk()
            ->assertViewHas('items', fn ($v) => $v instanceof LengthAwarePaginator);
    }
}
