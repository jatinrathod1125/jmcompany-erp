<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Shift extends Model {
 protected $fillable=['tenant_id','name','start_time','end_time']; public function assignments(){return $this->hasMany(ShiftAssignment::class);}
}
