<?php
namespace Tests\Feature;
use App\Models\{Appointment,Category,Plan,Product,SalonPackage,Tenant,User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class SalonBookingTest extends TestCase {
 use RefreshDatabase; private Tenant $tenant; private User $owner; private User $stylist; private Product $service;
 protected function setUp():void{parent::setUp();
  $plan=Plan::create(['name'=>'Growth','slug'=>'growth','price'=>499,'max_users'=>10,'max_products'=>1000,'features'=>[]]);
  $this->tenant=Tenant::create(['plan_id'=>$plan->id,'name'=>'JM Salon','slug'=>'jm-salon','business_type'=>'salon','status'=>'active','setup_completed_at'=>now()]);
  $this->owner=User::create(['tenant_id'=>$this->tenant->id,'name'=>'Owner','email'=>'salon@test.in','password'=>'password','role'=>'owner']);
  $this->stylist=User::create(['tenant_id'=>$this->tenant->id,'name'=>'Kiran Stylist','email'=>'stylist@test.in','password'=>'password','role'=>'cashier','commission_percent'=>20]);
  $cat=Category::create(['tenant_id'=>$this->tenant->id,'name'=>'Hair','is_active'=>true]);
  $this->service=Product::create(['tenant_id'=>$this->tenant->id,'category_id'=>$cat->id,'name'=>'Hair Cut','price'=>250,'duration_minutes'=>45,'is_available'=>true,'food_type'=>'na']);
 }
 public function test_public_salon_booking_and_conflict():void{
  $this->get('/jm-salon/store')->assertOk()->assertSee('Book appointment')->assertDontSee('Order online')->assertDontSee('Veg');
  $payload=['product_id'=>$this->service->id,'staff_id'=>$this->stylist->id,'date'=>today()->addDay()->toDateString(),'time'=>'11:00','customer_name'=>'Asha','phone'=>'9876543210'];
  $this->post('/jm-salon/book',$payload)->assertRedirect()->assertSessionHas('success');
  $this->post('/jm-salon/book',$payload)->assertRedirect()->assertSessionHas('error');
  $this->assertSame(1,Appointment::count());
  $this->getJson('/jm-salon/book/slots?product_id='.$this->service->id.'&staff_id='.$this->stylist->id.'&date='.today()->addDay()->toDateString())
   ->assertOk()->assertJsonMissing(['value'=>'11:00']);
 }
 public function test_package_membership_completion_and_commission():void{
  $package=SalonPackage::create(['tenant_id'=>$this->tenant->id,'name'=>'Glow','price'=>999,'sessions'=>3,'validity_days'=>90,'is_active'=>true]);
  $this->actingAs($this->owner)->post('/jm-salon/salon/memberships',['salon_package_id'=>$package->id,'customer_name'=>'Asha','phone'=>'9876543210'])->assertRedirect();
  $this->post('/jm-salon/book',['product_id'=>$this->service->id,'staff_id'=>$this->stylist->id,'date'=>today()->addDay()->toDateString(),'time'=>'12:00','customer_name'=>'Asha','phone'=>'9876543210']);
  $appointment=Appointment::firstOrFail(); $this->assertNotNull($appointment->customer_membership_id);
  $this->actingAs($this->owner)->get('/jm-salon/appointments')->assertOk()->assertSee('Salon Appointments');
  $this->actingAs($this->owner)->post("/jm-salon/appointments/{$appointment->id}/status",['status'=>'completed'])->assertRedirect();
  $this->assertDatabaseHas('staff_commissions',['appointment_id'=>$appointment->id,'amount'=>50]);
  $this->assertSame(1,$appointment->membership->fresh()->sessions_used);
 }
}
