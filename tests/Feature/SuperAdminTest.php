<?php
namespace Tests\Feature;
use App\Models\Announcement;
use App\Models\Lead;
use App\Models\Plan;
use App\Models\PlatformCoupon;
use App\Models\SubscriptionPayment;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SuperAdminTest extends TestCase
{
    use RefreshDatabase;
    private User $admin; private Tenant $tenant; private User $owner;
    protected function setUp(): void
    {
        parent::setUp();
        $plan = Plan::create(['name'=>'Growth','slug'=>'growth','price'=>499,'max_users'=>10,'max_products'=>1000,
            'features'=>['AI menu import'],'feature_flags'=>['ai_import','crm']]);
        Plan::create(['name'=>'Free','slug'=>'free','price'=>0,'max_users'=>2,'max_products'=>100,'features'=>[]]);
        $this->tenant = Tenant::create(['plan_id'=>$plan->id,'name'=>'Tea Post Cafe','slug'=>'tea-post-cafe',
            'business_type'=>'cafe','status'=>'active','setup_completed_at'=>now(),'trial_ends_at'=>now()->addDays(5)]);
        $this->owner = User::create(['tenant_id'=>$this->tenant->id,'name'=>'Owner','email'=>'cafe@test.in','password'=>'password','role'=>'owner']);
        $this->admin = User::create(['name'=>'Admin','email'=>'admin@test.in','password'=>'password','role'=>'owner','is_super_admin'=>true]);
    }
    public function test_admin_pages_and_tenant_forbidden(): void
    {
        foreach (['/admin','/admin/tenants','/admin/tenants/tea-post-cafe','/admin/billing','/admin/plans',
                  '/admin/announcements','/admin/leads','/admin/coupons','/admin/audit','/admin/system'] as $url) {
            $this->actingAs($this->admin)->get($url)->assertOk();
            $this->actingAs($this->owner)->get($url)->assertForbidden();
        }
    }
    public function test_impersonate_and_exit(): void
    {
        $this->actingAs($this->admin)->post('/admin/tenants/tea-post-cafe/impersonate')
            ->assertRedirect('/tea-post-cafe/dashboard');
        $this->assertAuthenticatedAs($this->owner);
        $this->get('/tea-post-cafe/dashboard')->assertOk()->assertSee('Super admin view');
        $this->post('/admin/stop-impersonate')->assertRedirect('/admin');
        $this->assertAuthenticatedAs($this->admin);
        $this->assertDatabaseHas('audit_logs', ['action'=>'impersonate.start']);
    }
    public function test_billing_refund_and_plan_edit(): void
    {
        $pay = SubscriptionPayment::create(['tenant_id'=>$this->tenant->id,'plan_id'=>$this->tenant->plan_id,
            'amount'=>499,'status'=>'paid','method'=>'demo','reference'=>'DEMO-TEST1','paid_at'=>now()]);
        $this->actingAs($this->admin)->get("/admin/billing/{$pay->id}/invoice")->assertOk()->assertSee('JM-SUB-');
        $this->actingAs($this->admin)->post("/admin/billing/{$pay->id}/refund")->assertRedirect();
        $this->assertSame('refunded', $pay->fresh()->status);
        $plan = $this->tenant->plan;
        $this->actingAs($this->admin)->put("/admin/plans/{$plan->id}", [
            'name'=>'Growth','price'=>599,'max_users'=>12,'max_products'=>2000,
            'features'=>"AI import\nCRM",'feature_flags'=>['ai_import'],'is_active'=>1])->assertRedirect();
        $this->assertSame(599, $plan->fresh()->price);
        $this->assertTrue($plan->fresh()->hasFeature('ai_import'));
        $this->assertFalse($plan->fresh()->hasFeature('payroll'));
    }
    public function test_announcement_lead_coupon_and_maintenance(): void
    {
        $this->actingAs($this->admin)->post('/admin/announcements', [
            'title'=>'Hello cafes','body'=>'New feature','audience'=>'business_type','audience_value'=>'cafe'])
            ->assertRedirect();
        $this->assertDatabaseHas('app_notifications', ['tenant_id'=>$this->tenant->id,'type'=>'announcement']);
        $this->actingAs($this->owner)->get('/tea-post-cafe/dashboard')->assertSee('Hello cafes');

        $this->post('/demo-request', ['name'=>'Ramesh','phone'=>'9876543210','business_type'=>'bakery'])
            ->assertRedirect();
        $this->assertDatabaseHas('leads', ['name'=>'Ramesh','status'=>'new']);

        PlatformCoupon::create(['code'=>'WELCOME20','type'=>'percent','value'=>20,'is_active'=>true]);
        $this->actingAs($this->owner)->post('/tea-post-cafe/subscription/upgrade',
            ['plan'=>'growth','coupon_code'=>'WELCOME20'])->assertRedirect();
        $this->assertDatabaseHas('subscription_payments', ['coupon_code'=>'WELCOME20','status'=>'paid']);

        $this->actingAs($this->admin)->put('/admin/settings', [
            'platform_name'=>'JM Company','support_email'=>'support@jmcompany.in','maintenance_mode'=>1])
            ->assertRedirect();
        $this->actingAs($this->owner)->get('/tea-post-cafe/dashboard')->assertStatus(503);
        $this->actingAs($this->admin)->get('/admin')->assertOk();
    }
}
