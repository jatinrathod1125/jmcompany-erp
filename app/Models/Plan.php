<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Plan extends Model
{
    protected $fillable = ['name', 'slug', 'price', 'max_users', 'max_products', 'features'];

    protected $casts = ['features' => 'array'];

    public function tenants()
    {
        return $this->hasMany(Tenant::class);
    }
}
