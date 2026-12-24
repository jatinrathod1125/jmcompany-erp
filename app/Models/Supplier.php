<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Supplier extends Model {
 protected $fillable=['tenant_id','name','contact_person','phone','email','gst_number','address','is_active']; protected $casts=['is_active'=>'boolean']; public function purchaseOrders(){return $this->hasMany(PurchaseOrder::class);}
}
