<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class CustomerMembership extends Model{protected $fillable=['tenant_id','customer_id','salon_package_id','customer_name','phone','sessions_total','sessions_used','amount_paid','expires_at','status'];protected $casts=['expires_at'=>'date','amount_paid'=>'float'];public function package(){return $this->belongsTo(SalonPackage::class,'salon_package_id');} public function remaining():int{return max(0,$this->sessions_total-$this->sessions_used);}}
