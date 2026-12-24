<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase3Test extends TestCase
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

    public function test_seeder_creates_customers_invoices_payments_feedback(): void
    {
        $this->assertGreaterThanOrEqual(6, $this->tenant->customers()->count());
        $this->assertEquals(6, $this->tenant->invoices()->count());
        $this->assertGreaterThan(0, $this->tenant->payments()->count());
        $this->assertGreaterThan(0, $this->tenant->feedbacks()->count());
        $this->assertGreaterThan(0, $this->tenant->invoices()->whereIn('status', ['unpaid', 'partial'])->count());
    }

    public function test_manual_invoice_totals_are_calculated_on_server(): void
    {
        $this->actingAs($this->owner)->post('/sweet-bakery/invoices', [
            'customer_name' => 'Test Customer',
            'discount' => 20,
            'paid_amount' => 100,
            'items' => [
                ['name' => 'Cake', 'qty' => 2, 'price' => 500, 'tax_percent' => 5],
                ['name' => 'Puff', 'qty' => 4, 'price' => 25, 'tax_percent' => 5],
            ],
        ])->assertRedirect();

        $invoice = $this->tenant->invoices()->latest()->first();
        $this->assertEquals(1100, $invoice->subtotal);
        $this->assertEquals(55, $invoice->tax);
        $this->assertEquals(1135, $invoice->total);
        $this->assertEquals('partial', $invoice->status);
        $this->assertEquals(1035, $invoice->dueAmount());
    }

    public function test_partial_payment_updates_invoice_status(): void
    {
        $invoice = $this->tenant->invoices()->where('status', 'unpaid')->first();

        $this->actingAs($this->owner)->post('/sweet-bakery/payments', [
            'invoice_id' => $invoice->id,
            'amount' => $invoice->dueAmount(),
            'method' => 'upi',
        ])->assertRedirect();

        $this->assertEquals('paid', $invoice->fresh()->status);
        $this->assertDatabaseHas('payments', ['method' => 'upi', 'tenant_id' => $this->tenant->id]);
    }

    public function test_invoice_designer_saves_design(): void
    {
        $this->actingAs($this->owner)->put('/sweet-bakery/invoice-designer', [
            'template' => 'classic', 'color' => '#059669',
            'footer' => 'Aabhar!', 'show_logo' => 1, 'show_gst' => 1,
        ])->assertRedirect();

        $design = $this->tenant->fresh()->invoiceDesign();
        $this->assertEquals('classic', $design['template']);
        $this->assertEquals('#059669', $design['color']);
        $this->assertFalse($design['show_phone']);
    }

    public function test_credit_note_refund_reduces_paid_amount(): void
    {
        $invoice = $this->tenant->invoices()->where('status', 'paid')->first();
        $paidBefore = $invoice->paid_amount;

        $this->actingAs($this->owner)->post('/sweet-bakery/credit-notes', [
            'invoice_id' => $invoice->id, 'amount' => 50,
            'method' => 'cash', 'reason' => 'Returned',
        ])->assertRedirect();

        $this->assertEquals($paidBefore - 50, $invoice->fresh()->paid_amount);
        $this->assertDatabaseHas('credit_notes', ['reason' => 'Returned']);
    }

    public function test_customer_crud_loyalty_and_birthdays(): void
    {
        $this->actingAs($this->owner)->post('/sweet-bakery/customers', [
            'name' => 'New Customer', 'phone' => '9000000001',
            'group_name' => 'VIP', 'birthday' => now()->addDays(2)->subYears(30)->toDateString(),
        ])->assertRedirect();

        $customer = $this->tenant->customers()->where('phone', '9000000001')->first();
        $this->assertNotNull($customer);

        $this->actingAs($this->owner)->post('/sweet-bakery/loyalty/adjust', [
            'customer_id' => $customer->id, 'points' => 100, 'reason' => 'Welcome bonus',
        ])->assertRedirect();
        $this->assertEquals(100, $customer->fresh()->loyalty_points);

        $this->actingAs($this->owner)->get('/sweet-bakery/birthdays')
            ->assertOk()->assertSee('New Customer');
        $this->actingAs($this->owner)->get('/sweet-bakery/customers/' . $customer->id)->assertOk();
    }

    public function test_public_feedback_form_and_campaign(): void
    {
        $this->get('/sweet-bakery/feedback')->assertOk();
        $this->post('/sweet-bakery/feedback', [
            'name' => 'Guest', 'rating' => 5, 'message' => 'Superb!',
        ])->assertOk()->assertSee('Thank you');
        $this->assertDatabaseHas('feedbacks', ['message' => 'Superb!']);

        $this->actingAs($this->owner)->post('/sweet-bakery/campaigns', [
            'title' => 'Test Offer', 'coupon_code' => 'WELCOME10',
            'message' => 'Hello {name}, offer chhe!',
        ])->assertRedirect();
        $this->assertDatabaseHas('campaigns', ['title' => 'Test Offer']);
    }

    public function test_day_close_and_print_views_and_tenant_isolation(): void
    {
        $this->actingAs($this->owner)->post('/sweet-bakery/day-close', [
            'actual_cash' => 1000,
        ])->assertRedirect();
        $this->assertDatabaseHas('day_closes', ['tenant_id' => $this->tenant->id]);

        $invoice = $this->tenant->invoices()->first();
        $this->actingAs($this->owner)->get('/sweet-bakery/invoices/' . $invoice->id . '/print')->assertOk();
        $this->actingAs($this->owner)->get('/sweet-bakery/invoices/' . $invoice->id . '/thermal')->assertOk();
        $this->actingAs($this->owner)->get('/sweet-bakery/dues')->assertOk();
        $this->actingAs($this->owner)->get('/sweet-bakery/payments')->assertOk();

        // another tenant's owner cannot open sweet-bakery invoices
        $cafeOwner = User::where('email', 'cafe@jmcompany.in')->first();
        $this->actingAs($cafeOwner)->get('/sweet-bakery/invoices')->assertForbidden();
    }
}
