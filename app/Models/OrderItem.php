<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    protected $fillable = ['order_id','product_id','combo_id','name','variant_name','addons','price','qty','tax_percent','total'];

    protected $casts = ['addons' => 'array', 'price' => 'float', 'total' => 'float'];

    public function order() { return $this->belongsTo(Order::class); }
    public function product() { return $this->belongsTo(Product::class); }
    public function combo() { return $this->belongsTo(Combo::class); }
}
