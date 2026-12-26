<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Coupon extends Model
{
    protected $fillable = ['tenant_id','code','type','value','min_order','max_discount','valid_till','used_count','is_active'];

    protected $casts = ['is_active' => 'boolean', 'valid_till' => 'date', 'value' => 'float'];

    // returns discount amount for a subtotal, 0 if coupon not usable
    public function discountFor(float $subtotal): float
    {
        if (! $this->is_active || $subtotal < $this->min_order) return 0;
        if ($this->valid_till && $this->valid_till->isPast()) return 0;

        // a percent coupon can never take more than the whole bill,
        // even if value was saved above 100
        $discount = $this->type === 'percent'
            ? $subtotal * min(max($this->value, 0), 100) / 100
            : max($this->value, 0);

        if ($this->max_discount) $discount = min($discount, $this->max_discount);

        return round(min($discount, $subtotal), 2);
    }
}
