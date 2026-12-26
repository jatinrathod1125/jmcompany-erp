<?php

namespace Tests\Feature;

use App\Http\Controllers\Tenant\InventoryController;
use App\Models\BranchStock;
use App\Models\Order;
use App\Models\Product;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Money batch: server-side POS pricing, discount/tax order, split
 * totals, held/cancel effects, loyalty, invoice/credit-note/payment
 * caps, payroll, purchase receiving, branch stock and day close.
 */
class MoneyHardeningTest extends TestCase
{
    use RefreshDatabase;

    protected Tenant $tenant;
    protected User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create([
            'name' => 'Money Test Bakery',
            'slug' => 'money-test',
            'business_type' => 'bakery',
            'tax_percent' => 5,
            'status' => 'active',
            'setup_completed_at' => now(),
            'settings' => ['loyalty' => ['earn_per_100' => 1, 'point_value' => 2]],
        ]);
        $this->owner = User::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Owner',
            'email' => 'owner@money.test',
            'password' => 'password',
            'role' => 'owner',
            'monthly_salary' => 0,
        ]);
    }

    private function product(array $attrs = []): Product
    {
        return $this->tenant->products()->create(array_merge([
            'name' => 'Item ' . uniqid(),
            'price' => 100,
            'cost_price' => 40,
            'tax_percent' => 0,
            'food_type' => 'veg',
            'stock_qty' => 50,
            'unit' => 'pc',
            'is_available' => true,
        ], $attrs));
    }

    private function pos(array $payload)
    {
        return $this->actingAs($this->owner)
            ->postJson('/money-test/pos/orders', array_merge([
                'type' => 'takeaway',
                'payment_method' => 'cash',
            ], $payload));
    }

    public function test_pos_prices_come_from_database_and_tax_is_after_discount(): void
    {
        $cake = $this->product(['name' => 'Cake', 'price' => 200, 'tax_percent' => 10, 'stock_qty' => 50]);
        $variant = $cake->variants()->create(['tenant_id' => $this->tenant->id, 'name' => 'Large', 'price' => 300]);
        $addon = $this->tenant->addons()->create(['name' => 'Extra Cream', 'price' => 50, 'is_active' => true]);
        $combo = $this->tenant->combos()->create(['name' => 'Party Combo', 'price' => 500, 'is_active' => true]);
        $combo->items()->create(['product_id' => $cake->id, 'qty' => 2]);

        // client tries to pay ₹1 for everything with 0% tax
        $response = $this->pos([
            'manual_discount_percent' => 10,
            'items' => [
                ['product_id' => $cake->id, 'variant_id' => $variant->id, 'name' => 'Free',
                    'price' => 1, 'qty' => 1, 'tax_percent' => 0,
                    'addons' => [['id' => $addon->id, 'name' => 'Extra Cream', 'price' => 1]]],
                ['combo_id' => $combo->id, 'name' => 'Party Combo', 'price' => 1, 'qty' => 1, 'tax_percent' => 0],
            ],
        ]);

        // subtotal (300+50)+500 = 850, 10% discount 85,
        // GST 10% on discounted 765 = 76.50, total 841.50
        $response->assertOk()->assertJson([
            'subtotal' => 850.0, 'discount' => 85.0, 'tax' => 76.5, 'total' => 841.5,
        ]);
        $order = Order::first();
        $this->assertEquals(300, $order->items[0]->price);
        $this->assertEquals(500, $order->items[1]->price);
        $this->assertEquals($combo->id, $order->items[1]->combo_id);
        // stock: 1 direct + 2 combo components
        $this->assertEquals(47, $cake->fresh()->stock_qty);
        // one cash ledger row for the amount actually taken
        $this->assertEquals(841.5, $order->payments()->completed()->sum('amount'));

        // discount can never exceed the subtotal / make total negative
        $this->pos([
            'manual_discount' => 99999,
            'items' => [['product_id' => $cake->id, 'qty' => 1]],
        ])->assertOk()->assertJson(['discount' => 200.0, 'tax' => 0.0, 'total' => 0.0]);

        // unknown / other-tenant style lines are rejected, not priced by client
        $this->pos(['items' => [['name' => 'Invented', 'price' => 1, 'qty' => 1]]])
            ->assertUnprocessable();
    }

    public function test_split_payments_must_add_up_to_total(): void
    {
        $product = $this->product(['price' => 100]);

        $this->pos([
            'payment_method' => 'split',
            'split_payments' => [
                ['name' => 'A', 'amount' => 60, 'method' => 'cash'],
                ['name' => 'B', 'amount' => 30, 'method' => 'upi'],
            ],
            'items' => [['product_id' => $product->id, 'qty' => 1]],
        ])->assertUnprocessable();
        $this->assertEquals(0, Order::count());

        $this->pos([
            'payment_method' => 'split',
            'split_payments' => [
                ['name' => 'A', 'amount' => 60, 'method' => 'cash'],
                ['name' => 'B', 'amount' => 40, 'method' => 'upi'],
            ],
            'items' => [['product_id' => $product->id, 'qty' => 1]],
        ])->assertOk();
        $order = Order::first();
        $this->assertEquals(100, $order->paid_amount);
        $this->assertEquals(2, $order->payments()->completed()->count());
        $this->assertEquals(100, $order->payments()->completed()->sum('amount'));

        // split endpoint on an existing bill has the same rule and
        // replaces (not duplicates) the payment ledger rows
        $this->actingAs($this->owner)->post("/money-test/orders/{$order->id}/split", [
            'split_payments' => [
                ['name' => 'A', 'amount' => 10, 'method' => 'cash'],
                ['name' => 'B', 'amount' => 10, 'method' => 'cash'],
            ],
        ])->assertSessionHas('error');
        $this->actingAs($this->owner)->post("/money-test/orders/{$order->id}/split", [
            'split_payments' => [
                ['name' => 'A', 'amount' => 50, 'method' => 'cash'],
                ['name' => 'B', 'amount' => 50, 'method' => 'card'],
            ],
        ])->assertRedirect();
        $this->assertEquals(100, $order->payments()->completed()->sum('amount'));
        $this->assertEquals(2, $order->payments()->completed()->count());
    }

    public function test_held_bill_moves_nothing_until_resumed_and_cancel_restores(): void
    {
        $product = $this->product(['name' => 'Held Cake', 'price' => 200, 'tax_percent' => 5, 'stock_qty' => 10]);
        $this->tenant->coupons()->create([
            'code' => 'HELD10', 'type' => 'percent', 'value' => 10,
            'min_order' => 0, 'is_active' => true,
        ]);
        $customer = $this->tenant->customers()->create([
            'name' => 'Regular', 'phone' => '9000000010', 'loyalty_points' => 100,
        ]);

        // 200 - 20 coupon - 40 loyalty (20 pts x ₹2) = 140 + 5% GST = 147
        $this->pos([
            'status' => 'held',
            'customer_phone' => '9000000010',
            'coupon_code' => 'HELD10',
            'loyalty_points' => 20,
            'items' => [['product_id' => $product->id, 'qty' => 1]],
        ])->assertOk()->assertJson(['total' => 147.0, 'status' => 'held']);

        $order = Order::first();
        $this->assertEquals(10, $product->fresh()->stock_qty);
        $this->assertEquals(0, $this->tenant->coupons()->first()->used_count);
        $this->assertEquals(100, $customer->fresh()->loyalty_points);
        $this->assertEquals(0, $customer->fresh()->total_orders);
        $this->assertEquals(0, $order->payments()->count());

        // resume through the existing kitchen status route
        $this->actingAs($this->owner)
            ->post("/money-test/kitchen/{$order->id}/status", ['status' => 'pending'])
            ->assertRedirect();
        $this->assertEquals(9, $product->fresh()->stock_qty);
        $this->assertEquals(1, $this->tenant->coupons()->first()->used_count);
        // 100 - 20 redeemed + 1 earned (₹147 bill, 1 pt per ₹100)
        $this->assertEquals(81, $customer->fresh()->loyalty_points);
        $this->assertEquals(1, $customer->fresh()->total_orders);
        $this->assertEquals(147, $customer->fresh()->total_spent);
        $this->assertEquals(147, $order->payments()->completed()->sum('amount'));

        // kitchen cancel restores everything exactly once
        $this->actingAs($this->owner)
            ->post("/money-test/kitchen/{$order->id}/status", ['status' => 'cancelled'])
            ->assertRedirect();
        $this->actingAs($this->owner)
            ->post("/money-test/kitchen/{$order->id}/status", ['status' => 'cancelled'])
            ->assertRedirect();
        $this->assertEquals(10, $product->fresh()->stock_qty);
        $this->assertEquals(0, $this->tenant->coupons()->first()->used_count);
        $this->assertEquals(100, $customer->fresh()->loyalty_points);
        $this->assertEquals(0, $customer->fresh()->total_orders);
        $this->assertEquals(0, $customer->fresh()->total_spent);
        $this->assertEquals(0, $order->payments()->completed()->sum('amount'));
        $this->assertEquals(0, $order->fresh()->paid_amount);
    }

    public function test_recipe_ingredients_and_stock_floor(): void
    {
        $flour = $this->product(['name' => 'Flour', 'price' => 10, 'stock_qty' => 1000, 'unit' => 'g']);
        $bread = $this->product(['name' => 'Bread', 'price' => 100, 'stock_qty' => 20]);
        $bread->recipe()->create([
            'tenant_id' => $this->tenant->id,
            'ingredients' => [['name' => 'Flour', 'qty' => '250', 'unit' => 'g', 'cost' => 18]],
        ]);

        $this->pos(['items' => [['product_id' => $bread->id, 'qty' => 2]]])->assertOk();
        $this->assertEquals(18, $bread->fresh()->stock_qty);
        $this->assertEquals(500, $flour->fresh()->stock_qty);

        $order = Order::first();
        $this->actingAs($this->owner)
            ->post("/money-test/kitchen/{$order->id}/status", ['status' => 'cancelled'])
            ->assertRedirect();
        $this->assertEquals(20, $bread->fresh()->stock_qty);
        $this->assertEquals(1000, $flour->fresh()->stock_qty);

        // selling more than stock never drives stock negative
        $scarce = $this->product(['name' => 'Scarce', 'stock_qty' => 2]);
        $this->pos(['items' => [['product_id' => $scarce->id, 'qty' => 5]]])->assertOk();
        $this->assertEquals(0, $scarce->fresh()->stock_qty);
    }

    public function test_order_numbers_are_tenant_date_sequenced_and_unique(): void
    {
        $product = $this->product();
        $this->pos(['items' => [['product_id' => $product->id, 'qty' => 1]]])->assertOk();
        $this->pos(['status' => 'held', 'items' => [['product_id' => $product->id, 'qty' => 1]]])->assertOk();

        $numbers = Order::pluck('order_no');
        $this->assertEquals(2, $numbers->unique()->count());
        foreach ($numbers as $number) {
            $this->assertMatchesRegularExpression(
                '/^MO-' . now()->format('Ymd') . '-\d{4}$/', $number);
        }
    }

    public function test_loyalty_mint_cap(): void
    {
        $customer = $this->tenant->customers()->create(['name' => 'Mint', 'phone' => '9000000020']);

        $this->actingAs($this->owner)->post('/money-test/loyalty/adjust', [
            'customer_id' => $customer->id, 'points' => 1001,
        ])->assertSessionHas('error');
        $this->assertEquals(0, $customer->fresh()->loyalty_points);

        $this->actingAs($this->owner)->post('/money-test/loyalty/adjust', [
            'customer_id' => $customer->id, 'points' => 1000,
        ])->assertRedirect();
        $this->assertEquals(1000, $customer->fresh()->loyalty_points);

        // redeem is capped at the balance
        $this->actingAs($this->owner)->post('/money-test/loyalty/adjust', [
            'customer_id' => $customer->id, 'points' => -99999,
        ])->assertRedirect();
        $this->assertEquals(0, $customer->fresh()->loyalty_points);
    }

    public function test_invoice_discount_cap_credit_note_cap_and_payment_overpay(): void
    {
        // discount capped, total never negative
        $this->actingAs($this->owner)->post('/money-test/invoices', [
            'customer_name' => 'Cap', 'discount' => 99999, 'paid_amount' => 99999,
            'items' => [['name' => 'Cake', 'qty' => 1, 'price' => 100, 'tax_percent' => 5]],
        ])->assertRedirect();
        $invoice = $this->tenant->invoices()->latest()->first();
        $this->assertEquals(105, $invoice->discount);
        $this->assertEquals(0, $invoice->total);
        $this->assertEquals(0, $invoice->paid_amount);

        // credit notes: cumulative refunds cannot exceed amount paid
        $this->actingAs($this->owner)->post('/money-test/invoices', [
            'customer_name' => 'Refund', 'paid_amount' => 100,
            'items' => [['name' => 'Cake', 'qty' => 1, 'price' => 100, 'tax_percent' => 5]],
        ])->assertRedirect();
        $invoice = $this->tenant->invoices()->latest()->first();
        $this->assertEquals(100, $invoice->paid_amount);

        $this->actingAs($this->owner)->post('/money-test/credit-notes', [
            'invoice_id' => $invoice->id, 'amount' => 60, 'method' => 'cash',
        ])->assertRedirect();
        $this->assertEquals(40, $invoice->fresh()->paid_amount);

        $this->actingAs($this->owner)->post('/money-test/credit-notes', [
            'invoice_id' => $invoice->id, 'amount' => 50, 'method' => 'cash',
        ])->assertSessionHas('error');
        $this->assertEquals(40, $invoice->fresh()->paid_amount);
        $this->assertEquals(1, $invoice->creditNotes()->count());

        // payment overpay guard
        $this->actingAs($this->owner)->post('/money-test/payments', [
            'invoice_id' => $invoice->id, 'amount' => 999, 'method' => 'upi',
        ])->assertSessionHas('error');
        $this->assertEquals(40, $invoice->fresh()->paid_amount);

        $due = $invoice->fresh()->dueAmount();
        $this->actingAs($this->owner)->post('/money-test/payments', [
            'invoice_id' => $invoice->id, 'amount' => $due, 'method' => 'upi',
        ])->assertRedirect();
        $this->assertEquals('paid', $invoice->fresh()->status);
    }

    public function test_order_and_invoice_payment_is_counted_once(): void
    {
        $product = $this->product(['price' => 100]);
        $this->pos([
            'paid_amount' => 40,
            'items' => [['product_id' => $product->id, 'qty' => 1]],
        ])->assertOk();
        $order = Order::first();
        $this->assertEquals(40, $order->payments()->completed()->sum('amount'));

        $this->actingAs($this->owner)
            ->post("/money-test/invoices/from-order/{$order->id}")->assertRedirect();
        $invoice = $this->tenant->invoices()->first();
        $this->assertEquals(40, $invoice->paid_amount);
        // invoicing did not create a second ledger row for the ₹40
        $this->assertEquals(40, $this->tenant->payments()->completed()->sum('amount'));

        // paying the invoice due settles the order too, one row
        $this->actingAs($this->owner)->post('/money-test/payments', [
            'invoice_id' => $invoice->id, 'amount' => 60, 'method' => 'cash',
        ])->assertRedirect();
        $this->assertEquals(100, $invoice->fresh()->paid_amount);
        $this->assertEquals(100, $order->fresh()->paid_amount);
        $this->assertEquals(100, $this->tenant->payments()->completed()->sum('amount'));

        // nothing more can be taken against either side
        $this->actingAs($this->owner)->post('/money-test/payments', [
            'order_id' => $order->id, 'amount' => 1, 'method' => 'cash',
        ])->assertSessionHas('error');
    }

    public function test_payroll_zero_present_paid_skip_and_advance_once(): void
    {
        $staff = User::create([
            'tenant_id' => $this->tenant->id, 'name' => 'Staff',
            'email' => 'staff@money.test', 'password' => 'password',
            'role' => 'cashier', 'monthly_salary' => 310000,
        ]);

        // month with no attendance at all: 0 present = 0 pay
        $this->actingAs($this->owner)->post('/money-test/payroll/generate', [
            'month' => '2020-01', 'bonus' => [$staff->id => 5000],
        ])->assertRedirect();
        $payroll = $this->tenant->payrolls()->where('user_id', $staff->id)
            ->where('month', '2020-01')->first();
        $this->assertEquals(0, $payroll->present_days);
        $this->assertEquals(0, $payroll->net_salary);
        $this->assertEquals(0, $payroll->advance_deducted);

        // current month: one present day, advance deducted once
        $this->tenant->attendances()->create([
            'user_id' => $staff->id, 'date' => today(), 'status' => 'present',
        ]);
        $advance = $this->tenant->salaryAdvances()->create([
            'user_id' => $staff->id, 'amount' => 5000, 'date' => today(),
            'status' => 'approved',
        ]);
        $month = now()->format('Y-m');
        $this->actingAs($this->owner)->post('/money-test/payroll/generate', [
            'month' => $month,
        ])->assertRedirect();
        $payroll = $this->tenant->payrolls()->where('user_id', $staff->id)
            ->where('month', $month)->first();
        $this->assertEquals(5000, $payroll->advance_deducted);
        $netBeforePay = $payroll->net_salary;
        $this->assertGreaterThan(0, $netBeforePay);

        $this->actingAs($this->owner)
            ->post("/money-test/payroll/{$payroll->id}/pay")->assertRedirect();
        $this->assertEquals('paid', $payroll->fresh()->status);
        $this->assertEquals('recovered', $advance->fresh()->status);
        $this->assertEquals(5000, $advance->fresh()->recovered_amount);

        // regenerating a paid month changes nothing, even if salary moved
        $staff->update(['monthly_salary' => 999999]);
        $this->actingAs($this->owner)->post('/money-test/payroll/generate', [
            'month' => $month,
        ])->assertRedirect();
        $this->assertEquals('paid', $payroll->fresh()->status);
        $this->assertEquals($netBeforePay, $payroll->fresh()->net_salary);
        $this->assertEquals(5000, $payroll->fresh()->advance_deducted);

        // and the advance is not deducted again next month
        $nextMonth = now()->addMonth()->format('Y-m');
        $this->actingAs($this->owner)->post('/money-test/payroll/generate', [
            'month' => $nextMonth,
        ])->assertRedirect();
        $next = $this->tenant->payrolls()->where('user_id', $staff->id)
            ->where('month', $nextMonth)->first();
        $this->assertEquals(0, $next->advance_deducted);
    }

    public function test_payroll_partial_advance_recovery_carries_forward(): void
    {
        $staff = User::create([
            'tenant_id' => $this->tenant->id, 'name' => 'Part Timer',
            'email' => 'part@money.test', 'password' => 'password',
            'role' => 'kitchen', 'monthly_salary' => 31000,
        ]);
        $this->tenant->attendances()->create([
            'user_id' => $staff->id, 'date' => today(), 'status' => 'present',
        ]);
        $advance = $this->tenant->salaryAdvances()->create([
            'user_id' => $staff->id, 'amount' => 5000, 'date' => today(),
            'status' => 'approved',
        ]);

        $month = now()->format('Y-m');
        $this->actingAs($this->owner)->post('/money-test/payroll/generate', [
            'month' => $month,
        ])->assertRedirect();
        $payroll = $this->tenant->payrolls()->where('user_id', $staff->id)
            ->where('month', $month)->first();
        // one present day earns ~₹1000, so only that much is deducted
        $this->assertLessThan(5000, $payroll->advance_deducted);
        $this->assertEquals(0, $payroll->net_salary);

        $this->actingAs($this->owner)
            ->post("/money-test/payroll/{$payroll->id}/pay")->assertRedirect();
        $advance->refresh();
        $this->assertEquals($payroll->advance_deducted, $advance->recovered_amount);
        $this->assertEquals('approved', $advance->status);
        $this->assertGreaterThan(0, $advance->remaining());
    }

    public function test_purchase_partial_receive_cap_and_cancelled_block(): void
    {
        $supplier = $this->tenant->suppliers()->create(['name' => 'Supplier']);
        $product = $this->product(['name' => 'Raw Material', 'stock_qty' => 10]);

        $this->actingAs($this->owner)->post('/money-test/purchases', [
            'supplier_id' => $supplier->id,
            'items' => [['product_id' => $product->id, 'qty' => 10, 'cost_price' => 50]],
        ])->assertRedirect();
        $po = $this->tenant->purchaseOrders()->latest()->first();
        $item = $po->items()->first();

        $this->actingAs($this->owner)
            ->post("/money-test/purchases/{$po->id}/receive", ['received' => [$item->id => 4]])
            ->assertRedirect();
        $this->assertEquals('partially_received', $po->fresh()->status);
        $this->assertEquals(4, $item->fresh()->received_qty);
        $this->assertEquals(14, $product->fresh()->stock_qty);

        // receiving more than ordered is capped at the balance due
        $this->actingAs($this->owner)
            ->post("/money-test/purchases/{$po->id}/receive", ['received' => [$item->id => 99]])
            ->assertRedirect();
        $this->assertEquals('received', $po->fresh()->status);
        $this->assertEquals(10, $item->fresh()->received_qty);
        $this->assertEquals(20, $product->fresh()->stock_qty);

        // cancelled PO cannot be received
        $this->actingAs($this->owner)->post('/money-test/purchases', [
            'supplier_id' => $supplier->id,
            'items' => [['product_id' => $product->id, 'qty' => 5, 'cost_price' => 50]],
        ])->assertRedirect();
        $po2 = $this->tenant->purchaseOrders()->latest()->first();
        $this->actingAs($this->owner)
            ->post("/money-test/purchases/{$po2->id}/cancel")->assertRedirect();
        $this->actingAs($this->owner)
            ->post("/money-test/purchases/{$po2->id}/receive")
            ->assertSessionHas('error');
        $this->assertEquals('cancelled', $po2->fresh()->status);
        $this->assertEquals(20, $product->fresh()->stock_qty);
    }

    public function test_stock_transfer_moves_branch_stock_and_reverses(): void
    {
        $product = $this->product(['name' => 'Transferable', 'stock_qty' => 20]);

        $this->actingAs($this->owner)->post('/money-test/stock-transfers', [
            'product_id' => $product->id, 'qty' => 3,
            'from_branch' => 'Main Store', 'to_branch' => 'Branch 2',
        ])->assertRedirect();
        $this->assertEquals(17, $product->fresh()->stock_qty);
        $this->assertEquals(3, BranchStock::where('tenant_id', $this->tenant->id)
            ->where('product_id', $product->id)->where('branch', 'Branch 2')->value('qty'));

        // branch cannot send more than it holds
        $this->actingAs($this->owner)->post('/money-test/stock-transfers', [
            'product_id' => $product->id, 'qty' => 99,
            'from_branch' => 'Branch 2', 'to_branch' => 'Main Store',
        ])->assertSessionHas('error');
        $this->assertEquals(17, $product->fresh()->stock_qty);

        // reverse the original transfer (route pending, call directly)
        $transfer = $this->tenant->stockTransfers()->latest()->first();
        app(InventoryController::class)->destroyTransfer($this->tenant, $transfer);
        $this->assertEquals(20, $product->fresh()->stock_qty);
        $this->assertEquals(0, BranchStock::where('tenant_id', $this->tenant->id)
            ->where('product_id', $product->id)->where('branch', 'Branch 2')->value('qty'));
        $this->assertEquals('reversed', $transfer->fresh()->status);
    }

    public function test_day_close_expected_cash_is_cash_in_minus_cash_refunds(): void
    {
        $product = $this->product(['price' => 100]);

        // ₹100 cash POS + ₹30 UPI POS
        $this->pos(['items' => [['product_id' => $product->id, 'qty' => 1]]])->assertOk();
        $this->pos([
            'payment_method' => 'upi',
            'items' => [['product_id' => $product->id, 'qty' => 1]],
            'manual_discount' => 70,
        ])->assertOk()->assertJson(['total' => 30.0]);

        // ₹50 cash taken with a manual invoice, ₹20 cash refunded
        $this->actingAs($this->owner)->post('/money-test/invoices', [
            'customer_name' => 'Day Close', 'paid_amount' => 50, 'payment_method' => 'cash',
            'items' => [['name' => 'Cake', 'qty' => 1, 'price' => 50, 'tax_percent' => 0]],
        ])->assertRedirect();
        $invoice = $this->tenant->invoices()->latest()->first();
        $this->actingAs($this->owner)->post('/money-test/credit-notes', [
            'invoice_id' => $invoice->id, 'amount' => 20, 'method' => 'cash',
        ])->assertRedirect();

        $this->actingAs($this->owner)->post('/money-test/day-close', [
            'actual_cash' => 130,
        ])->assertRedirect();

        $close = $this->tenant->dayCloses()->first();
        $this->assertEquals(150, $close->cash_sales);
        $this->assertEquals(30, $close->upi_sales);
        $this->assertEquals(20, $close->refunds);
        $this->assertEquals(130, $close->expected_cash);
        $this->assertEquals(0, $close->difference);
    }
}
