<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Payroll extends Model {
 protected $fillable=['tenant_id','user_id','month','basic_salary','present_days','total_days','advance_deducted','bonus','net_salary','status']; protected $casts=['basic_salary'=>'float','present_days'=>'float','advance_deducted'=>'float','bonus'=>'float','net_salary'=>'float']; public function user(){return $this->belongsTo(User::class);}
}
