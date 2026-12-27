<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Appointment extends Model{protected $fillable=['tenant_id','customer_id','product_id','staff_id','customer_membership_id','customer_name','phone','service_name','starts_at','ends_at','duration_minutes','price','commission_percent','commission_amount','status','source','notes'];protected $casts=['starts_at'=>'datetime','ends_at'=>'datetime','price'=>'float','commission_amount'=>'float'];public function staff(){return $this->belongsTo(User::class,'staff_id');} public function product(){return $this->belongsTo(Product::class);} public function customer(){return $this->belongsTo(Customer::class);} public function membership(){return $this->belongsTo(CustomerMembership::class,'customer_membership_id');}}
