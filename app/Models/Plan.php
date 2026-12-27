<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Plan extends Model
{
    protected $fillable = ['name', 'slug', 'price', 'max_users', 'max_products', 'features', 'feature_flags', 'is_active'];

    protected $casts = ['features' => 'array', 'feature_flags' => 'array', 'is_active' => 'boolean'];

    /** machine-readable feature keys super admin can toggle per plan */
    public const FEATURE_KEYS = [
        'ai_import' => 'AI menu/product import',
        'crm' => 'CRM & loyalty',
        'inventory' => 'Inventory',
        'whatsapp' => 'WhatsApp offers',
        'payroll' => 'Payroll',
        'analytics' => 'Advanced analytics',
        'multi_outlet' => 'Multi-outlet',
        'priority_support' => 'Priority support',
    ];

    public function featureFlags(): array
    {
        if (is_array($this->feature_flags) && $this->feature_flags !== []) {
            return $this->feature_flags;
        }
        // defaults for plans seeded before feature_flags existed
        return match ($this->slug) {
            'pro' => array_keys(self::FEATURE_KEYS),
            'growth' => ['ai_import', 'crm', 'inventory', 'whatsapp'],
            default => [],
        };
    }

    public function hasFeature(string $key): bool
    {
        return in_array($key, $this->featureFlags(), true);
    }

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
