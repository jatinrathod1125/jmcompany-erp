<?php
namespace App\Http\Controllers\Tenant;
use App\Http\Controllers\Controller;
use App\Models\{Appointment,Customer,CustomerMembership,Product,SalonPackage,StaffCommission,Tenant,User};
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SalonBookingController extends Controller
{
    private function stylists(Tenant $tenant) {
        return $tenant->users()->whereIn('role',['owner','manager','cashier','kitchen'])->orderBy('name')->get();
    }
    public function publicStore(Tenant $tenant) {
        abort_if($tenant->isSuspended() || $tenant->business_type !== 'salon',404);
        $categories=$tenant->categories()->where('is_active',true)->with(['products'=>fn($q)=>$q->where('is_available',true)->orderBy('name')])->orderBy('sort_order')->get()->filter(fn($c)=>$c->products->isNotEmpty());
        $phone=preg_replace('/\D/','',$tenant->phone??''); if(strlen($phone)===10)$phone='91'.$phone;
        return view('public.salon-store',['tenant'=>$tenant,'categories'=>$categories,'stylists'=>$this->stylists($tenant),
            'packages'=>SalonPackage::where('tenant_id',$tenant->id)->where('is_active',true)->get(),'whatsapp'=>$phone]);
    }
    public function slots(Request $request,Tenant $tenant) {
        abort_if($tenant->business_type!=='salon',404);
        $data=$request->validate(['staff_id'=>['required',Rule::exists('users','id')->where('tenant_id',$tenant->id)],
            'product_id'=>['required',Rule::exists('products','id')->where('tenant_id',$tenant->id)],'date'=>'required|date']);
        $product=Product::findOrFail($data['product_id']); $duration=max(15,(int)($product->duration_minutes?:60));
        $day=Carbon::parse($data['date'])->startOfDay(); $slots=[];
        for($t=$day->copy()->setTime(10,0);$t->copy()->addMinutes($duration)->lte($day->copy()->setTime(20,0));$t->addMinutes(30)){
            if($t->isPast()) continue;
            $end=$t->copy()->addMinutes($duration);
            $busy=Appointment::where('tenant_id',$tenant->id)->where('staff_id',$data['staff_id'])
                ->whereIn('status',['pending','confirmed','in_progress'])->where('starts_at','<',$end)->where('ends_at','>',$t)->exists();
            if(!$busy)$slots[]=['value'=>$t->format('H:i'),'label'=>$t->format('h:i A')];
        }
        return response()->json(['duration'=>$duration,'slots'=>$slots]);
    }
    public function book(Request $request,Tenant $tenant) {
        abort_if($tenant->isSuspended()||$tenant->business_type!=='salon',404);
        $data=$request->validate(['product_id'=>['required',Rule::exists('products','id')->where('tenant_id',$tenant->id)],
            'staff_id'=>['required',Rule::exists('users','id')->where('tenant_id',$tenant->id)],
            'date'=>'required|date|after_or_equal:today','time'=>'required|date_format:H:i',
            'customer_name'=>'required|string|max:80','phone'=>'required|string|max:20','notes'=>'nullable|string|max:500']);
        $product=Product::findOrFail($data['product_id']); $staff=User::findOrFail($data['staff_id']);
        $duration=max(15,(int)($product->duration_minutes?:60));
        $start=Carbon::parse($data['date'].' '.$data['time']); $end=$start->copy()->addMinutes($duration);
        if($start->isPast()||$start->hour<10||$end->gt($start->copy()->setTime(20,0)))
            return back()->withInput()->with('error','Please choose a future slot between 10 AM and 8 PM.');
        $appointment=DB::transaction(function()use($tenant,$data,$product,$staff,$duration,$start,$end){
            // lock staff row to serialize concurrent bookings for same stylist
            User::whereKey($staff->id)->lockForUpdate()->first();
            $conflict=Appointment::where('tenant_id',$tenant->id)->where('staff_id',$staff->id)
                ->whereIn('status',['pending','confirmed','in_progress'])->where('starts_at','<',$end)->where('ends_at','>',$start)->exists();
            if($conflict) return null;
            $customer=Customer::firstOrCreate(['tenant_id'=>$tenant->id,'phone'=>$data['phone']],['name'=>$data['customer_name']]);
            $membership=CustomerMembership::where('tenant_id',$tenant->id)->where('phone',$data['phone'])->where('status','active')
                ->whereColumn('sessions_used','<','sessions_total')->where(fn($q)=>$q->whereNull('expires_at')->orWhere('expires_at','>=',today()))->first();
            $percent=(float)($staff->commission_percent??0);
            return Appointment::create(['tenant_id'=>$tenant->id,'customer_id'=>$customer->id,'product_id'=>$product->id,'staff_id'=>$staff->id,
                'customer_membership_id'=>$membership?->id,'customer_name'=>$data['customer_name'],'phone'=>$data['phone'],
                'service_name'=>$product->name,'starts_at'=>$start,'ends_at'=>$end,'duration_minutes'=>$duration,'price'=>$product->price,
                'commission_percent'=>$percent,'commission_amount'=>round($product->price*$percent/100,2),'status'=>'pending','source'=>'online','notes'=>$data['notes']??null]);
        });
        if(!$appointment) return back()->withInput()->with('error','That stylist is already booked at this time. Please choose another slot.');
        $tenant->appNotifications()->create(['title'=>'New salon appointment','message'=>$appointment->customer_name.' · '.$appointment->service_name.' · '.$appointment->starts_at->format('d M h:i A'),'type'=>'appointment']);
        return back()->with('success','Appointment requested for '.$appointment->starts_at->format('d M, h:i A').' with '.$staff->name.'. Salon will confirm shortly.');
    }
    public function index(Request $request,Tenant $tenant) {
        abort_if($tenant->business_type!=='salon',404);
        $date=$request->input('date',today()->toDateString());
        $appointments=Appointment::with(['staff','product','membership.package'])->where('tenant_id',$tenant->id)
            ->whereDate('starts_at',$date)->orderBy('starts_at')->get();
        $week=Appointment::where('tenant_id',$tenant->id)->whereBetween('starts_at',[today(),today()->addDays(6)->endOfDay()])
            ->orderBy('starts_at')->get()->groupBy(fn($a)=>$a->starts_at->toDateString());
        return view('tenant.salon.appointments',['tenant'=>$tenant,'date'=>$date,'appointments'=>$appointments,'week'=>$week,
            'packages'=>SalonPackage::where('tenant_id',$tenant->id)->latest()->get(),
            'memberships'=>CustomerMembership::with('package')->where('tenant_id',$tenant->id)->latest()->take(30)->get(),
            'commissions'=>StaffCommission::with('staff')->where('tenant_id',$tenant->id)->latest('earned_at')->take(30)->get(),
            'commissionTotal'=>StaffCommission::where('tenant_id',$tenant->id)->whereMonth('earned_at',now()->month)->sum('amount'),
            'stylists'=>$this->stylists($tenant),'services'=>$tenant->products()->where('is_available',true)->orderBy('name')->get()]);
    }
    public function status(Request $request,Tenant $tenant,Appointment $appointment) {
        abort_if($appointment->tenant_id!==$tenant->id,404);
        $data=$request->validate(['status'=>'required|in:pending,confirmed,in_progress,completed,cancelled,no_show']);
        DB::transaction(function()use($appointment,$data,$tenant){
            $was=$appointment->status; $appointment->update(['status'=>$data['status']]);
            if($data['status']==='completed'&&$was!=='completed'){
                if($appointment->membership && $appointment->membership->remaining()>0){
                    $appointment->membership->increment('sessions_used');
                    if($appointment->membership->fresh()->remaining()===0)$appointment->membership->update(['status'=>'completed']);
                }
                if($appointment->commission_amount>0) StaffCommission::firstOrCreate(['appointment_id'=>$appointment->id],
                    ['tenant_id'=>$tenant->id,'staff_id'=>$appointment->staff_id,'amount'=>$appointment->commission_amount,
                     'percent'=>$appointment->commission_percent,'status'=>'earned','earned_at'=>now()]);
            }
        });
        return back()->with('success','Appointment '.$data['status'].'.');
    }
    public function storePackage(Request $request,Tenant $tenant){
        $data=$request->validate(['name'=>'required|max:100','description'=>'nullable|max:500','price'=>'required|numeric|min:0',
            'sessions'=>'required|integer|min:1|max:100','validity_days'=>'required|integer|min:1|max:730','services'=>'nullable|max:500']);
        $data['services']=array_values(array_filter(array_map('trim',explode(',', $data['services']??''))));
        SalonPackage::create($data+['tenant_id'=>$tenant->id,'is_active'=>true]);
        return back()->with('success','Package created.');
    }
    public function togglePackage(Tenant $tenant,SalonPackage $package){
        abort_if($package->tenant_id!==$tenant->id,404); $package->update(['is_active'=>!$package->is_active]);
        return back()->with('success','Package updated.');
    }
    public function storeMembership(Request $request,Tenant $tenant){
        $data=$request->validate(['salon_package_id'=>['required',Rule::exists('salon_packages','id')->where('tenant_id',$tenant->id)],
            'customer_name'=>'required|max:80','phone'=>'required|max:20','amount_paid'=>'nullable|numeric|min:0']);
        $package=SalonPackage::findOrFail($data['salon_package_id']);
        $customer=Customer::firstOrCreate(['tenant_id'=>$tenant->id,'phone'=>$data['phone']],['name'=>$data['customer_name']]);
        CustomerMembership::create(['tenant_id'=>$tenant->id,'customer_id'=>$customer->id,'salon_package_id'=>$package->id,
            'customer_name'=>$data['customer_name'],'phone'=>$data['phone'],'sessions_total'=>$package->sessions,
            'amount_paid'=>$data['amount_paid']??$package->price,'expires_at'=>today()->addDays($package->validity_days),'status'=>'active']);
        return back()->with('success','Membership sold.');
    }
    public function commission(Request $request,Tenant $tenant,User $user){
        abort_if($user->tenant_id!==$tenant->id,404);
        $data=$request->validate(['commission_percent'=>'required|numeric|min:0|max:100']);
        $user->update($data); return back()->with('success','Commission updated for '.$user->name.'.');
    }
}
