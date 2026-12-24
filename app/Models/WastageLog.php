<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class WastageLog extends Model {
 protected $fillable=['tenant_id','product_id','qty','reason','cost_loss']; protected $casts=['cost_loss'=>'float']; public function product(){return $this->belongsTo(Product::class);}
}
