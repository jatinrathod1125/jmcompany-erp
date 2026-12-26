<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class SalaryAdvance extends Model {
 protected $fillable=['tenant_id','user_id','payroll_id','amount','recovered_amount','date','reason','status'];
 protected $casts=['amount'=>'float','recovered_amount'=>'float','date'=>'date'];
 public function user(){return $this->belongsTo(User::class);}
 public function payroll(){return $this->belongsTo(Payroll::class);}
 // still owed by the staff member
 public function remaining(): float { return max(0, round($this->amount - $this->recovered_amount, 2)); }
}
