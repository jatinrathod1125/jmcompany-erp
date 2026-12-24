<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Recipe extends Model
{
    protected $fillable = ['tenant_id','product_id','ingredients','notes'];

    protected $casts = ['ingredients' => 'array'];

    public function product() { return $this->belongsTo(Product::class); }

    public function getTotalCostAttribute(): float
    {
        return collect($this->ingredients)->sum(fn ($i) => (float) ($i['cost'] ?? 0));
    }
}
