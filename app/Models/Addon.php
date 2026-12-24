<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Addon extends Model
{
    protected $fillable = ['tenant_id','name','price','is_active'];

    protected $casts = ['is_active' => 'boolean', 'price' => 'float'];
}
