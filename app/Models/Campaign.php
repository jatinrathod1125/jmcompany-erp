<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Campaign extends Model {
 protected $fillable=['tenant_id','title','coupon_code','group_name','message','recipients','status'];
 
}
