<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class PurchaseOrderItem extends Model {
 protected $fillable=['purchase_order_id','product_id','name','qty','received_qty','cost_price']; protected $casts=['cost_price'=>'float']; public function product(){return $this->belongsTo(Product::class);} public function purchaseOrder(){return $this->belongsTo(PurchaseOrder::class);}
}
