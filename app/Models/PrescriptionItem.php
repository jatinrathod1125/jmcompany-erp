<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PrescriptionItem extends Model
{
    protected $fillable = [
        'tenant_id', 'prescription_id', 'product_id', 'product_batch_id',
        'name', 'dosage', 'duration_days', 'qty', 'unit', 'instructions', 'price',
    ];

    protected $casts = [
        'duration_days' => 'integer',
        'qty' => 'integer',
        'price' => 'float',
    ];

    public function tenant() { return $this->belongsTo(Tenant::class); }
    public function prescription() { return $this->belongsTo(Prescription::class); }
    public function product() { return $this->belongsTo(Product::class); }
    public function batch() { return $this->belongsTo(ProductBatch::class, 'product_batch_id'); }

    public function getTotalAttribute(): float
    {
        return round($this->qty * (float) $this->price, 2);
    }
}
