<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class StockMovement extends Model {
 protected $fillable=['tenant_id','product_id','user_id','type','qty','balance_after','reason']; public function product(){return $this->belongsTo(Product::class);} public function user(){return $this->belongsTo(User::class);}
}
