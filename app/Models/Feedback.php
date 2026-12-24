<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Feedback extends Model {
 protected $table='feedbacks';
 protected $fillable=['tenant_id','customer_id','name','phone','rating','message','is_read'];
 protected $casts=['is_read'=>'boolean'];
}
