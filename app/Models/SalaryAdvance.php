<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class SalaryAdvance extends Model {
 protected $fillable=['tenant_id','user_id','amount','date','reason','status']; protected $casts=['amount'=>'float','date'=>'date']; public function user(){return $this->belongsTo(User::class);}
}
