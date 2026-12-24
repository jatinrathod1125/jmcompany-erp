<?php
namespace Tests\Feature;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase4Test extends TestCase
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

    public function test_seeder_creates_inventory_and_hr_data(): void
    {
        $this->assertEquals(3, $this->tenant->suppliers()->count());
        $this->assertEquals(2, $this->tenant->purchaseOrders()->count());
        $this->assertGreaterThan(0, $this->tenant->attendances()->count());
        $this->assertGreaterThan(0, $this->tenant->payrolls()->count());
        $this->assertNotNull($this->tenant->products()->first()->barcode);
    }

    public function test_stock_adjust_logs_movement(): void
    {
        $product = $this->tenant->products()->first();
        $before = $product->stock_qty;
        $this->actingAs($this->owner)->post("/sweet-bakery/stock/{$product->id}/adjust",
            ['qty' => 10, 'reason' => 'Count fix'])->assertRedirect();
        $this->assertEquals($before + 10, $product->fresh()->stock_qty);
        $this->assertDatabaseHas('stock_movements', ['type' => 'adjust', 'qty' => 10]);
    }

    public function test_purchase_order_receive_updates_stock(): void
    {
        $supplier = $this->tenant->suppliers()->first();
        $product = $this->tenant->products()->first();
        $before = $product->stock_qty;
        $this->actingAs($this->owner)->post('/sweet-bakery/purchases', [
            'supplier_id' => $supplier->id,
            'items' => [['product_id' => $product->id, 'qty' => 15, 'cost_price' => 100]],
        ])->assertRedirect();
        $po = $this->tenant->purchaseOrders()->latest()->first();
        $this->assertEquals(1500, $po->total);

        $this->actingAs($this->owner)->post("/sweet-bakery/purchases/{$po->id}/receive")->assertRedirect();
        $this->assertEquals('received', $po->fresh()->status);
        $this->assertEquals($before + 15, $product->fresh()->stock_qty);
    }

    public function test_wastage_and_transfer_reduce_stock(): void
    {
        $product = $this->tenant->products()->orderByDesc('stock_qty')->first();
        $before = $product->stock_qty;
        $this->actingAs($this->owner)->post('/sweet-bakery/wastage',
            ['product_id' => $product->id, 'qty' => 2, 'reason' => 'Expired'])->assertRedirect();
        $this->actingAs($this->owner)->post('/sweet-bakery/stock-transfers',
            ['product_id' => $product->id, 'qty' => 3, 'from_branch' => 'Main Store', 'to_branch' => 'Branch 2'])
            ->assertRedirect();
        $this->assertEquals($before - 5, $product->fresh()->stock_qty);
    }

    public function test_attendance_and_payroll_generation(): void
    {
        $staff = $this->tenant->users()->get();
        $status = $staff->mapWithKeys(fn ($u) => [$u->id => 'present'])->all();
        $this->actingAs($this->owner)->post('/sweet-bakery/attendance',
            ['date' => today()->toDateString(), 'status' => $status])->assertRedirect();
        $this->assertEquals($staff->count(),
            $this->tenant->attendances()->whereDate('date', today())->count());

        $month = now()->format('Y-m');
        $this->actingAs($this->owner)->post('/sweet-bakery/payroll/generate',
            ['month' => $month])->assertRedirect();
        $this->assertEquals($staff->count(), $this->tenant->payrolls()->where('month', $month)->count());
        // manager advance of 3000 must be deducted
        $manager = User::where('email', 'manager@sweetbakery.in')->first();
        $payroll = $this->tenant->payrolls()->where('user_id', $manager->id)->where('month', $month)->first();
        $this->assertEquals(3000, $payroll->advance_deducted);
    }

    public function test_tenant_isolation_for_suppliers(): void
    {
        $other = Tenant::where('slug', 'brew-cafe')->first();
        $supplier = $other->suppliers()->first();
        $this->actingAs($this->owner)
            ->delete("/sweet-bakery/suppliers/{$supplier->id}")->assertNotFound();
    }

    public function test_inventory_and_hr_pages_load(): void
    {
        foreach (['stock','low-stock','suppliers','purchases','wastage','stock-transfers','barcode',
                  'hr/staff','attendance','shifts','payroll','advances','performance'] as $page) {
            $this->actingAs($this->owner)->get("/sweet-bakery/{$page}")->assertOk();
        }
    }
}
