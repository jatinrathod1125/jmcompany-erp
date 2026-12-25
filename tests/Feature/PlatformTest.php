<?php

namespace Tests\Feature;

use App\Models\Plan;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlatformTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_landing_page_loads_with_plans(): void
    {
        $this->get('/')->assertOk()->assertSee('JM')->assertSee('Growth');
    }

    public function test_demo_login_opens_bakery_dashboard(): void
    {
        $this->post('/demo-login')->assertRedirect('/sweet-bakery/dashboard');
        $this->get('/sweet-bakery/dashboard')->assertOk()->assertSee('Sweet Bakery');
    }

    public function test_demo_login_is_post_only_not_get(): void
    {
        // GET login would be login-CSRF-able / prefetchable; the
        // one-click demo stays POST + @csrf (419s were an unstable
        // APP_KEY across instances, not the form).
        $this->get('/demo-login')->assertStatus(405);
    }

    public function test_register_creates_tenant_and_goes_to_wizard(): void
    {
        $this->post('/register', [
            'name' => 'Test Owner', 'business_name' => 'Test Bakery',
            'slug' => 'test-bakery', 'business_type' => 'bakery',
            'email' => 'owner@test.in',
            'password' => 'secret1', 'password_confirmation' => 'secret1',
        ])->assertRedirect('/test-bakery/setup');

        $this->assertDatabaseHas('tenants', ['slug' => 'test-bakery']);
    }

    public function test_tenant_isolation_blocks_other_business(): void
    {
        $cafeOwner = User::where('email', 'cafe@jmcompany.in')->first();

        $this->actingAs($cafeOwner)->get('/sweet-bakery/dashboard')->assertForbidden();
    }

    public function test_cashier_cannot_open_staff_page(): void
    {
        $cashier = User::where('email', 'cashier@sweetbakery.in')->first();

        $this->actingAs($cashier)->get('/sweet-bakery/staff')->assertForbidden();
    }

    public function test_super_admin_can_suspend_tenant(): void
    {
        $admin = User::where('email', 'admin@jmcompany.in')->first();
        $tenant = Tenant::where('slug', 'brew-cafe')->first();

        $this->actingAs($admin)->get('/admin')->assertOk();
        $this->actingAs($admin)->post("/admin/tenants/{$tenant->slug}/toggle");
        $this->assertSame('suspended', $tenant->fresh()->status);
    }

    public function test_owner_can_upgrade_plan(): void
    {
        $owner = User::where('email', 'cafe@jmcompany.in')->first();

        $this->actingAs($owner)->post('/brew-cafe/subscription/upgrade', ['plan' => 'pro']);

        $this->assertSame('pro', $owner->tenant->fresh()->plan->slug);
    }
}
