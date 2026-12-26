<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Plan;
use App\Models\Product;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

// Security + data hardening batch: tenant FK scoping, login throttle,
// password reset, email verification, demo-seed gate, report date
// validation, CSV formula injection, owner-only backup.
class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        $this->setEnv('SEED_DEMO', null);
        $this->setEnv('SUPER_ADMIN_PASSWORD', null);
        parent::tearDown();
    }

    private function setEnv(string $key, ?string $value): void
    {
        if ($value === null) {
            putenv($key);
            unset($_ENV[$key], $_SERVER[$key]);
        } else {
            putenv("{$key}={$value}");
            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
        }
    }

    private function seedDemo(): void
    {
        $this->setEnv('SEED_DEMO', 'true');
        $this->seed(DatabaseSeeder::class);
    }

    private function owner(): User
    {
        return User::where('email', 'demo@jmcompany.in')->firstOrFail();
    }

    // ---- tenant FK leaks ----

    public function test_product_cannot_use_another_tenants_category(): void
    {
        $this->seedDemo();
        $cafe = Tenant::where('slug', 'brew-cafe')->firstOrFail();
        $foreignCategory = Category::where('tenant_id', $cafe->id)->firstOrFail();

        $this->actingAs($this->owner())->post('/sweet-bakery/products', [
            'name' => 'Leak Cake', 'category_id' => $foreignCategory->id,
            'price' => 100, 'food_type' => 'veg',
        ])->assertSessionHasErrors('category_id');

        $this->assertDatabaseMissing('products', ['name' => 'Leak Cake']);
    }

    public function test_combo_cannot_use_another_tenants_product(): void
    {
        $this->seedDemo();
        $cafe = Tenant::where('slug', 'brew-cafe')->firstOrFail();
        $foreignProduct = Product::where('tenant_id', $cafe->id)->firstOrFail();

        $this->actingAs($this->owner())->post('/sweet-bakery/combos', [
            'name' => 'Leak Combo', 'price' => 199,
            'items' => [['product_id' => $foreignProduct->id, 'qty' => 1]],
        ])->assertSessionHasErrors('items.0.product_id');

        $this->assertDatabaseMissing('combos', ['name' => 'Leak Combo']);
    }

    public function test_variant_cannot_use_another_tenants_product(): void
    {
        $this->seedDemo();
        $cafe = Tenant::where('slug', 'brew-cafe')->firstOrFail();
        $foreignProduct = Product::where('tenant_id', $cafe->id)->firstOrFail();

        $this->actingAs($this->owner())->post('/sweet-bakery/variants', [
            'product_id' => $foreignProduct->id, 'name' => 'Large', 'price' => 150,
        ])->assertSessionHasErrors('product_id');
    }

    // ---- login throttle ----

    public function test_login_is_throttled_after_five_failed_attempts(): void
    {
        $this->seedDemo();
        RateLimiter::clear('login:demo@jmcompany.in|127.0.0.1');

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', [
                'email' => 'demo@jmcompany.in', 'password' => 'wrong-password',
            ])->assertSessionHasErrors('email');
        }

        // even the correct password is refused inside the minute
        $this->post('/login', [
            'email' => 'demo@jmcompany.in', 'password' => 'password',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    // ---- password reset ----

    public function test_forgot_password_creates_hashed_token_without_leaking_it(): void
    {
        $this->seedDemo();

        $this->post('/forgot-password', ['email' => 'demo@jmcompany.in'])
            ->assertSessionHas('success')
            ->assertSessionMissing('reset_url'); // only flashed in local env

        $row = DB::table('password_reset_tokens')
            ->where('email', 'demo@jmcompany.in')->first();
        $this->assertNotNull($row);
        $this->assertNotSame('', $row->token);

        // unknown email: same answer, no token row (no enumeration)
        $this->post('/forgot-password', ['email' => 'nobody@example.in'])
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => 'nobody@example.in']);
    }

    public function test_password_reset_with_valid_token_then_token_cannot_be_reused(): void
    {
        $this->seedDemo();
        DB::table('password_reset_tokens')->insert([
            'email' => 'demo@jmcompany.in',
            'token' => Hash::make('plain-reset-token'),
            'created_at' => now(),
        ]);

        $this->post('/reset-password', [
            'token' => 'plain-reset-token', 'email' => 'demo@jmcompany.in',
            'password' => 'new-secret', 'password_confirmation' => 'new-secret',
        ])->assertRedirect('/login');

        $this->assertTrue(Hash::check('new-secret', $this->owner()->password));
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => 'demo@jmcompany.in']);

        $this->post('/reset-password', [
            'token' => 'plain-reset-token', 'email' => 'demo@jmcompany.in',
            'password' => 'another-secret', 'password_confirmation' => 'another-secret',
        ])->assertSessionHasErrors('email');
    }

    public function test_expired_password_reset_token_is_rejected(): void
    {
        $this->seedDemo();
        DB::table('password_reset_tokens')->insert([
            'email' => 'demo@jmcompany.in',
            'token' => Hash::make('old-token'),
            'created_at' => now()->subMinutes(61),
        ]);

        $this->post('/reset-password', [
            'token' => 'old-token', 'email' => 'demo@jmcompany.in',
            'password' => 'new-secret', 'password_confirmation' => 'new-secret',
        ])->assertSessionHasErrors('email');
        $this->assertTrue(Hash::check('password', $this->owner()->password));
    }

    public function test_forgot_and_reset_pages_load(): void
    {
        $this->get('/forgot-password')->assertOk()->assertSee('Forgot your password?');
        $this->get('/reset-password/some-token?email=demo@jmcompany.in')
            ->assertOk()->assertSee('Reset your password');
        $this->get('/login')->assertOk()->assertSee('Forgot password?');
    }

    // ---- email verification (optional, signed) ----

    public function test_signed_verification_link_marks_email_verified(): void
    {
        $this->seedDemo();
        $user = $this->owner();
        $this->assertNull($user->email_verified_at);

        $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), [
            'id' => $user->id, 'hash' => sha1($user->email),
        ]);
        $this->get($url)->assertRedirect('/login');
        $this->assertNotNull($user->fresh()->email_verified_at);

        // tampered signature is refused
        $this->get(str_replace('signature=', 'signature=x', $url))->assertForbidden();
    }

    // ---- demo seed gate ----

    public function test_seeder_without_seed_demo_only_seeds_plans(): void
    {
        $this->setEnv('SEED_DEMO', null);
        $this->setEnv('SUPER_ADMIN_PASSWORD', null);
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(3, Plan::count());
        $this->assertSame(0, Tenant::count());
        $this->assertDatabaseMissing('users', ['email' => 'demo@jmcompany.in']);
        $this->assertDatabaseMissing('users', ['email' => 'admin@jmcompany.in']);

        // one-click demo login is closed too
        $this->post('/demo-login')->assertNotFound();
    }

    public function test_seeder_with_seed_demo_and_super_admin_password_env(): void
    {
        $this->setEnv('SEED_DEMO', 'true');
        $this->setEnv('SUPER_ADMIN_PASSWORD', 'env-admin-secret');
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseHas('tenants', ['slug' => 'sweet-bakery']);
        $admin = User::where('email', 'admin@jmcompany.in')->firstOrFail();
        $this->assertTrue(Hash::check('env-admin-secret', $admin->password));
    }

    // ---- reports: date validation + CSV formula injection ----

    public function test_report_rejects_invalid_reversed_and_overlong_ranges(): void
    {
        $this->seedDemo();
        $owner = $this->owner();

        $this->actingAs($owner)->get('/sweet-bakery/reports/sales?from=garbage&to=2026-12-01')
            ->assertSessionHasErrors('from');
        $this->actingAs($owner)->get('/sweet-bakery/reports/sales?from=2026-12-10&to=2026-12-01')
            ->assertSessionHasErrors('from');
        $this->actingAs($owner)->get('/sweet-bakery/reports/sales?from=2024-01-01&to=2026-12-01')
            ->assertSessionHasErrors('from');
        $this->actingAs($owner)->get('/sweet-bakery/reports/sales?from=2026-12-01&to=2026-12-26')
            ->assertOk();
    }

    public function test_csv_export_escapes_formula_cells(): void
    {
        $this->seedDemo();
        $bakery = Tenant::where('slug', 'sweet-bakery')->firstOrFail();
        $bakery->customers()->create([
            'name' => '=2+5+cmd', 'phone' => '+919999999999',
        ]);

        $response = $this->actingAs($this->owner())
            ->get('/sweet-bakery/reports/export/customers.csv');
        $response->assertOk();
        $csv = $response->streamedContent();
        $this->assertStringContainsString("'=2+5+cmd", $csv);
        $this->assertStringContainsString("'+919999999999", $csv);
        $this->assertStringNotContainsString("\n=2+5", $csv);
    }

    // ---- backup owner-only ----

    public function test_backup_is_owner_only(): void
    {
        $this->seedDemo();
        $manager = User::where('email', 'manager@sweetbakery.in')->firstOrFail();
        $cashier = User::where('email', 'cashier@sweetbakery.in')->firstOrFail();

        $this->actingAs($manager)->get('/sweet-bakery/backup')->assertForbidden();
        $this->actingAs($manager)->get('/sweet-bakery/backup/download.json')->assertForbidden();
        $this->actingAs($cashier)->get('/sweet-bakery/backup/download.json')->assertForbidden();
        $this->actingAs($this->owner())->get('/sweet-bakery/backup')->assertOk();
        $this->actingAs($this->owner())->get('/sweet-bakery/backup/download.json')->assertOk();
    }
}
