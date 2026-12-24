<?php
namespace Tests\Feature;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase5Test extends TestCase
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

    public function test_seeder_creates_30_day_history(): void
    {
        $this->assertGreaterThan(50, $this->tenant->orders()
            ->where('order_no', 'like', 'HIST-%')->count());
    }

    public function test_all_report_pages_load(): void
    {
        foreach (['sales', 'products', 'gst', 'profit-loss', 'staff', 'export'] as $page) {
            $this->actingAs($this->owner)
                ->get("/sweet-bakery/reports/{$page}")->assertOk();
        }
    }

    public function test_sales_report_respects_date_range(): void
    {
        $this->actingAs($this->owner)
            ->get('/sweet-bakery/reports/sales?from=' . now()->subDays(6)->toDateString()
                . '&to=' . now()->toDateString())
            ->assertOk()->assertSee('Total Sales');
    }

    public function test_csv_export_downloads(): void
    {
        $this->actingAs($this->owner)->get('/sweet-bakery/reports/export/sales.csv')
            ->assertOk()->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $this->actingAs($this->owner)->get('/sweet-bakery/reports/export/products.csv')->assertOk();
    }

    public function test_analytics_notifications_activity_backup_load(): void
    {
        foreach (['analytics', 'notifications', 'activity-log', 'backup', 'storefront'] as $page) {
            $this->actingAs($this->owner)->get("/sweet-bakery/{$page}")->assertOk();
        }
    }

    public function test_notifications_generated_from_conditions(): void
    {
        $this->actingAs($this->owner)->get('/sweet-bakery/notifications')->assertOk();
        // seeded dues + low stock should create notifications
        $this->assertGreaterThan(0, $this->tenant->appNotifications()->count());
        $this->actingAs($this->owner)->post('/sweet-bakery/notifications/read-all');
        $this->assertEquals(0, $this->tenant->appNotifications()->whereNull('read_at')->count());
    }

    public function test_backup_json_downloads(): void
    {
        $this->actingAs($this->owner)->get('/sweet-bakery/backup/download.json')
            ->assertOk()->assertHeader('Content-Type', 'application/json');
    }

    public function test_public_storefront_loads_without_login(): void
    {
        $this->get('/sweet-bakery/store')->assertOk()
            ->assertSee('Sweet Bakery')->assertSee('Order on WhatsApp');
    }

    public function test_reports_tenant_isolation(): void
    {
        // cafe owner cannot open bakery reports
        $cafeOwner = User::where('email', 'cafe@jmcompany.in')->first();
        if ($cafeOwner) {
            $this->actingAs($cafeOwner)->get('/sweet-bakery/reports/sales')
                ->assertStatus(403);
        }
    }
}
