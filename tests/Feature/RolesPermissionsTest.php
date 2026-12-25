<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\MenuImportParser;
use App\Support\Permissions;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RolesPermissionsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function user(string $email): User
    {
        return User::where('email', $email)->firstOrFail();
    }

    public function test_permission_matrix_rules(): void
    {
        $this->assertTrue(Permissions::can('owner', 'backup.manage'));
        $this->assertFalse(Permissions::can('manager', 'backup.manage'));
        $this->assertFalse(Permissions::can('manager', 'payroll.pay'));
        $this->assertFalse(Permissions::can('manager', 'subscription.manage'));
        $this->assertFalse(Permissions::can('manager', 'settings.manage'));
        $this->assertTrue(Permissions::can('manager', 'payroll.view'));
        $this->assertTrue(Permissions::can('cashier', 'pos.use'));
        $this->assertFalse(Permissions::can('cashier', 'customers.manage'));
        $this->assertTrue(Permissions::can('kitchen', 'kitchen.update'));
        $this->assertFalse(Permissions::can('kitchen', 'dashboard.view'));
        $this->assertSame(['manager', 'cashier', 'kitchen'],
            Permissions::assignableRoles('manager'));
    }

    public function test_kitchen_only_opens_kitchen_and_kot(): void
    {
        $kitchen = $this->user('kitchen@spiceroute.in');

        $this->actingAs($kitchen)->get('/spice-route/kitchen')->assertOk();
        $this->actingAs($kitchen)->get('/spice-route/kots')->assertOk();
        $this->actingAs($kitchen)->get('/spice-route/dashboard')->assertForbidden();
        $this->actingAs($kitchen)->get('/spice-route/pos')->assertForbidden();
        $this->actingAs($kitchen)->get('/spice-route/products')->assertForbidden();
        $this->actingAs($kitchen)->get('/spice-route/payroll')->assertForbidden();
        $this->actingAs($kitchen)->get('/spice-route/backup')->assertForbidden();
        $this->actingAs($kitchen)->get('/spice-route/customers')->assertForbidden();
    }

    public function test_cashier_billing_yes_admin_no(): void
    {
        $cashier = $this->user('cashier@sweetbakery.in');

        $this->actingAs($cashier)->get('/sweet-bakery/pos')->assertOk();
        $this->actingAs($cashier)->get('/sweet-bakery/orders')->assertOk();
        $this->actingAs($cashier)->get('/sweet-bakery/customers')->assertOk();
        $this->actingAs($cashier)->get('/sweet-bakery/invoices')->assertOk();
        $this->actingAs($cashier)->get('/sweet-bakery/staff')->assertForbidden();
        $this->actingAs($cashier)->get('/sweet-bakery/reports/sales')->assertForbidden();
        $this->actingAs($cashier)->get('/sweet-bakery/stock')->assertForbidden();
        $this->actingAs($cashier)->get('/sweet-bakery/credit-notes')->assertForbidden();
        $this->actingAs($cashier)->post('/sweet-bakery/customers', [
            'name' => 'Nope', 'phone' => '9999999999',
        ])->assertForbidden();
    }

    public function test_manager_limits(): void
    {
        $manager = $this->user('manager@sweetbakery.in');

        $this->actingAs($manager)->get('/sweet-bakery/dashboard')->assertOk();
        $this->actingAs($manager)->get('/sweet-bakery/payroll')->assertOk();
        $this->actingAs($manager)->get('/sweet-bakery/settings')->assertOk();
        $this->actingAs($manager)->get('/sweet-bakery/subscription')->assertForbidden();
        $this->actingAs($manager)->get('/sweet-bakery/backup')->assertForbidden();
        $this->actingAs($manager)->put('/sweet-bakery/settings', [])
            ->assertForbidden();
    }

    public function test_manager_cannot_create_or_edit_owner(): void
    {
        $manager = $this->user('manager@sweetbakery.in');
        $owner = $this->user('demo@jmcompany.in');

        $this->actingAs($manager)->post('/sweet-bakery/staff', [
            'name' => 'Fake Owner', 'email' => 'fake@owner.in',
            'role' => 'owner', 'password' => 'secret1',
        ])->assertSessionHasErrors('role');
        $this->assertDatabaseMissing('users', ['email' => 'fake@owner.in']);

        $this->actingAs($manager)
            ->get("/sweet-bakery/staff/{$owner->id}/edit")->assertForbidden();
        $this->actingAs($manager)->put("/sweet-bakery/staff/{$owner->id}", [
            'name' => 'Hacked', 'email' => $owner->email, 'role' => 'cashier',
        ])->assertForbidden();
        $this->actingAs($manager)
            ->delete("/sweet-bakery/staff/{$owner->id}")->assertForbidden();
        $this->assertSame('owner', $owner->fresh()->role);
    }

    public function test_owner_can_open_roles_matrix_and_backup(): void
    {
        $owner = $this->user('demo@jmcompany.in');

        $this->actingAs($owner)->get('/sweet-bakery/roles')
            ->assertOk()->assertSee('Who can do what')->assertSee('Kitchen');
        $this->actingAs($owner)->get('/sweet-bakery/backup')->assertOk();
        $this->actingAs($owner)->get('/sweet-bakery/subscription')->assertOk();
    }

    public function test_sidebar_hides_no_access_modules_for_kitchen(): void
    {
        $kitchen = $this->user('kitchen@spiceroute.in');

        $this->actingAs($kitchen)->get('/spice-route/kitchen')
            ->assertOk()
            ->assertSee('Kitchen Display')
            ->assertDontSee('Payroll')
            ->assertDontSee('Backup / Export');
    }

    public function test_ai_providers_env_driven_no_hardcoded_key(): void
    {
        // no keys in test env = smart parser mode, page still loads
        $this->assertNull(MenuImportParser::activeProvider());
        $this->assertCount(3, MenuImportParser::providers());

        $owner = $this->user('demo@jmcompany.in');
        $this->actingAs($owner)->get('/sweet-bakery/menu-import')
            ->assertOk()
            ->assertSee('Free AI providers')
            ->assertSee('GEMINI_API_KEY')
            ->assertSee('GROQ_API_KEY')
            ->assertSee('OPENROUTER_API_KEY');
    }
}
