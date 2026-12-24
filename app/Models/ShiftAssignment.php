<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class ShiftAssignment extends Model {
 protected $fillable=['tenant_id','shift_id','user_id','date']; protected $casts=['date'=>'date']; public function shift(){return $this->belongsTo(Shift::class);} public function user(){return $this->belongsTo(User::class);}
}
