<?php
namespace Database\Seeders;
use App\Models\{Appointment,Customer,CustomerMembership,SalonPackage,Tenant};
use Illuminate\Database\Seeder;
class SalonSampleSeeder extends Seeder {
 public function run(): void {
  foreach(Tenant::where('business_type','salon')->get() as $tenant){
   $durations=['Hair Cut'=>45,'Kids Hair Cut'=>30,'Beard'=>30,'Hair Spa'=>60,'Hair Color'=>90,'Keratin'=>180,'Smoothening'=>180,'Facial'=>60,'Clean Up'=>45,'De-Tan'=>45,'Head Massage'=>30,'Manicure'=>45,'Pedicure'=>60,'Bridal'=>240,'Party Makeup'=>90,'Eyebrow'=>15,'Waxing'=>45];
   foreach($tenant->products as $p){foreach($durations as $k=>$v)if(str_contains($p->name,$k)){$p->update(['duration_minutes'=>$v,'food_type'=>'na']);break;}}
   foreach($tenant->users as $u){$pct=str_contains(strtolower($u->name),'stylist')?20:(str_contains(strtolower($u->email),'beautician')?15:($u->role==='manager'?5:0));if(!$u->commission_percent)$u->update(['commission_percent'=>$pct]);}
   $packages=collect([
    ['Glow Membership','Facial + clean-up sessions for regular glow care',3999,6,180,['Facial','Clean Up','De-Tan']],
    ['Grooming Pack','Haircut and beard sessions for the month',1499,6,90,['Hair Cut','Beard Trim']],
    ['Bridal Trial Pack','Makeup trial, facial and hair spa before the big day',5999,3,60,['Party Makeup','Facial','Hair Spa']],
   ])->map(fn($r)=>SalonPackage::firstOrCreate(['tenant_id'=>$tenant->id,'name'=>$r[0]],
    ['description'=>$r[1],'price'=>$r[2],'sessions'=>$r[3],'validity_days'=>$r[4],'services'=>$r[5],'is_active'=>true]));
   $customers=$tenant->customers()->take(2)->get();
   foreach($customers as $i=>$customer){
    CustomerMembership::firstOrCreate(['tenant_id'=>$tenant->id,'phone'=>$customer->phone,'salon_package_id'=>$packages[$i%$packages->count()]->id],
     ['customer_id'=>$customer->id,'customer_name'=>$customer->name,'sessions_total'=>$packages[$i%$packages->count()]->sessions,
      'sessions_used'=>$i,'amount_paid'=>$packages[$i%$packages->count()]->price,'expires_at'=>today()->addDays(120),'status'=>'active']);
   }
   if(Appointment::where('tenant_id',$tenant->id)->count()===0){
    $staff=$tenant->users()->where('role','cashier')->first()??$tenant->users()->first();
    $services=$tenant->products()->whereIn('name',['Hair Cut','Facial','Beard Trim'])->get();
    foreach($services as $i=>$service){
     $start=today()->addDays($i)->setTime(11+$i*2,0); $customer=$customers[$i%$customers->count()]??null;
     Appointment::create(['tenant_id'=>$tenant->id,'customer_id'=>$customer?->id,'product_id'=>$service->id,'staff_id'=>$staff?->id,
      'customer_name'=>$customer?->name??'Walk-in Customer','phone'=>$customer?->phone??'9876543210','service_name'=>$service->name,
      'starts_at'=>$start,'ends_at'=>$start->copy()->addMinutes($service->duration_minutes?:60),'duration_minutes'=>$service->duration_minutes?:60,
      'price'=>$service->price,'commission_percent'=>$staff?->commission_percent??0,
      'commission_amount'=>round($service->price*($staff?->commission_percent??0)/100,2),'status'=>$i===0?'confirmed':'pending','source'=>'demo']);
    }
   }
  }
 }
}
