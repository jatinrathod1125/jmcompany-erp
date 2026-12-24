<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class StockTransfer extends Model {
 protected $fillable=['tenant_id','product_id','from_branch','to_branch','qty','status']; public function product(){return $this->belongsTo(Product::class);}
}
