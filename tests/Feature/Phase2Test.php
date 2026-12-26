<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use App\Support\MenuImportParser;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase2Test extends TestCase
{
    use RefreshDatabase;

    protected Tenant $tenant;
    protected User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->tenant = Tenant::where('slug', 'sweet-bakery')->first();
        $this->owner = User::where('email', 'demo@jmcompany.in')->first();
    }

    public function test_seeder_creates_menu_tables_coupons_and_orders(): void
    {
        $this->assertGreaterThan(5, $this->tenant->products()->count());
        $this->assertGreaterThan(0, $this->tenant->categories()->count());
        $this->assertEquals(6, $this->tenant->diningTables()->count());
        $this->assertDatabaseHas('coupons', ['code' => 'WELCOME10']);
        $this->assertGreaterThan(0, $this->tenant->orders()->count());
    }

    public function test_owner_can_add_category_and_product(): void
    {
        $this->actingAs($this->owner)
            ->post('/sweet-bakery/categories', ['name' => 'Breads', 'icon' => '🍞'])
            ->assertRedirect();

        $this->actingAs($this->owner)
            ->post('/sweet-bakery/products', [
                'name' => 'Garlic Bread', 'price' => 120, 'food_type' => 'veg',
            ])->assertRedirect('/sweet-bakery/products');

        $this->assertDatabaseHas('products', ['name' => 'Garlic Bread', 'tenant_id' => $this->tenant->id]);
    }

    public function test_menu_text_parser_reads_categories_and_prices(): void
    {
        $items = MenuImportParser::parseText(MenuImportParser::sampleMenu());

        $this->assertCount(9, $items);
        $this->assertEquals('Cakes', $items[0]['category']);
        $this->assertEquals(550.0, $items[0]['price']);
        $this->assertEquals('non_veg', collect($items)->firstWhere('name', 'Chicken Puff (non-veg)')['food_type']);
    }

    public function test_ai_import_confirm_creates_products(): void
    {
        $this->actingAs($this->owner)
            ->post('/sweet-bakery/menu-import/confirm', ['items' => [
                ['name' => 'Imported Cake', 'category' => 'Cakes', 'price' => 500, 'food_type' => 'veg', 'include' => 1],
                ['name' => 'Skipped Item', 'category' => 'Cakes', 'price' => 100, 'food_type' => 'veg'],
            ]])->assertRedirect('/sweet-bakery/products');

        $this->assertDatabaseHas('products', ['name' => 'Imported Cake']);
        $this->assertDatabaseMissing('products', ['name' => 'Skipped Item']);
    }

    public function test_public_qr_menu_loads_without_login(): void
    {
        $this->get('/sweet-bakery/menu')->assertOk()->assertSee('Sweet Bakery');
    }

    public function test_pos_order_calculates_totals_and_coupon_on_server(): void
    {
        $product = $this->tenant->products()->where('name', 'Chocolate Truffle Cake')->first();

        $response = $this->actingAs($this->owner)->postJson('/sweet-bakery/pos/orders', [
            'type' => 'takeaway', 'payment_method' => 'upi', 'coupon_code' => 'WELCOME10',
            'items' => [[
                'product_id' => $product->id, 'name' => $product->name,
                'price' => 550, 'qty' => 2, 'tax_percent' => 5, 'addons' => [],
            ]],
        ]);

        // subtotal 1100, coupon 110, GST 5% after discount = 49.50, total 1039.50
        $response->assertOk()->assertJson(['total' => 1039.5]);
        $this->assertDatabaseHas('orders', ['coupon_code' => 'WELCOME10', 'type' => 'takeaway']);
    }

    public function test_kitchen_status_flow_and_split_bill(): void
    {
        $order = $this->tenant->orders()->where('status', 'pending')->first();

        $this->actingAs($this->owner)
            ->post("/sweet-bakery/kitchen/{$order->id}/status", ['status' => 'preparing'])
            ->assertRedirect();
        $this->assertEquals('preparing', $order->fresh()->status);

        $this->actingAs($this->owner)
            ->post("/sweet-bakery/orders/{$order->id}/split", ['split_payments' => [
                ['name' => 'A', 'amount' => round($order->total / 2, 2), 'method' => 'upi'],
                ['name' => 'B', 'amount' => round($order->total - round($order->total / 2, 2), 2), 'method' => 'cash'],
            ]])->assertRedirect();
        $this->assertEquals('split', $order->fresh()->payment_method);
    }

    public function test_other_tenant_cannot_see_products(): void
    {
        $cafeOwner = User::where('email', 'cafe@jmcompany.in')->first();
        $this->actingAs($cafeOwner)->get('/sweet-bakery/products')->assertForbidden();
        $this->actingAs($cafeOwner)->get('/sweet-bakery/pos')->assertForbidden();
    }
}
