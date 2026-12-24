<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Combo extends Model
{
    protected $fillable = ['tenant_id','name','description','price','is_active'];

    protected $casts = ['is_active' => 'boolean', 'price' => 'float'];

    public function items() { return $this->hasMany(ComboItem::class); }

    // what the items would cost bought separately
    public function getMrpAttribute(): float
    {
        return $this->items->sum(fn ($i) => ($i->product?->price ?? 0) * $i->qty);
    }
}
