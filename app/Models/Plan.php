<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Plan extends Model
{
    protected $fillable = ['name', 'slug', 'price', 'max_users', 'max_products', 'features'];

    protected $casts = ['features' => 'array'];

    protected static function booted(): void
    {
        // Landing/subscription read plans through this cache key.
        static::saved(fn () => \Illuminate\Support\Facades\Cache::forget('jm.plans.all'));
        static::deleted(fn () => \Illuminate\Support\Facades\Cache::forget('jm.plans.all'));
    }

    public function tenants()
    {
        return $this->hasMany(Tenant::class);
    }
}
