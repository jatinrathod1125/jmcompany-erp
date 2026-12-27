<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $fillable = ['tenant_id','category_id','name','description','image','price','cost_price','tax_percent','food_type','stock_qty','unit','low_stock_alert','barcode','is_available','is_featured','duration_minutes'];

    protected $casts = ['is_available' => 'boolean', 'is_featured' => 'boolean', 'price' => 'float'];

    public function category() { return $this->belongsTo(Category::class); }
    public function variants() { return $this->hasMany(ProductVariant::class); }
    public function recipe() { return $this->hasOne(Recipe::class); }
    public function branchStocks() { return $this->hasMany(BranchStock::class); }

    public function getImageUrlAttribute(): ?string
    {
        if ($this->image) return str_starts_with($this->image, 'http') ? $this->image : asset('storage/' . $this->image);
        return \App\Support\ProductImages::for($this->name);
    }
}
