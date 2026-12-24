<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Attendance extends Model {
 protected $table='attendances'; protected $fillable=['tenant_id','user_id','date','status','check_in','check_out']; protected $casts=['date'=>'date']; public function user(){return $this->belongsTo(User::class);}
}
