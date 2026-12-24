<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SalesSummary extends Model
{
    protected $fillable = ['tenant_id', 'date', 'amount', 'orders'];

    protected $casts = ['date' => 'date'];

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }
}
