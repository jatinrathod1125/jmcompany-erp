<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class PurchaseOrder extends Model {
 protected $fillable=['tenant_id','supplier_id','po_no','status','total','expected_date','received_at','notes']; protected $casts=['total'=>'float','expected_date'=>'date','received_at'=>'datetime']; public function supplier(){return $this->belongsTo(Supplier::class);} public function items(){return $this->hasMany(PurchaseOrderItem::class);}
}
