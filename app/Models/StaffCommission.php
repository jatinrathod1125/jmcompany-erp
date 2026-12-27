<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class StaffCommission extends Model{protected $fillable=['tenant_id','appointment_id','staff_id','amount','percent','status','earned_at'];protected $casts=['earned_at'=>'datetime','amount'=>'float'];public function staff(){return $this->belongsTo(User::class,'staff_id');} public function appointment(){return $this->belongsTo(Appointment::class);}}
