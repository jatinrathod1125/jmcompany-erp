<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductVariant extends Model
{
    protected $fillable = ['tenant_id','product_id','name','price','is_default'];

    protected $casts = ['is_default' => 'boolean', 'price' => 'float'];

    public function product() { return $this->belongsTo(Product::class); }
}
