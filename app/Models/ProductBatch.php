<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * One received lot of a product, with its own expiry date.
 *
 * Expiry alerts are computed from expiry_date (never stored), so
 * they are always correct without a cron: expired = expiry before
 * today, expiring soon = expiry within EXPIRING_SOON_DAYS.
 */
class ProductBatch extends Model
{
    /** Alert window for "expiring soon" (pharmacy return-to-vendor window). */
    public const EXPIRING_SOON_DAYS = 90;

    protected $fillable = [
        'tenant_id', 'product_id', 'supplier_id', 'batch_no',
        'mfg_date', 'expiry_date', 'qty', 'mrp', 'cost_price', 'notes',
    ];

    protected $casts = [
        'mfg_date' => 'date',
        'expiry_date' => 'date',
        'qty' => 'integer',
        'mrp' => 'float',
        'cost_price' => 'float',
    ];

    public function tenant() { return $this->belongsTo(Tenant::class); }
    public function product() { return $this->belongsTo(Product::class); }
    public function supplier() { return $this->belongsTo(Supplier::class); }
    public function prescriptionItems()
    {
        return $this->hasMany(PrescriptionItem::class, 'product_batch_id');
    }

    // ---- computed expiry state ----

    /** Negative when already expired. */
    public function getDaysToExpiryAttribute(): int
    {
        return (int) now()->startOfDay()->diffInDays($this->expiry_date->startOfDay(), false);
    }

    public function getIsExpiredAttribute(): bool
    {
        return $this->days_to_expiry < 0;
    }

    public function getIsExpiringSoonAttribute(): bool
    {
        return $this->days_to_expiry >= 0
            && $this->days_to_expiry <= self::EXPIRING_SOON_DAYS;
    }

    /** expired | expiring_soon | ok */
    public function getExpiryStatusAttribute(): string
    {
        if ($this->is_expired) return 'expired';
        if ($this->is_expiring_soon) return 'expiring_soon';

        return 'ok';
    }

    /** Stock value at cost, for the expiry-loss figure. */
    public function getStockValueAttribute(): float
    {
        return round(max(0, $this->qty) * (float) $this->cost_price, 2);
    }

    // ---- scopes (all assume the caller already tenant-scopes) ----

    public function scopeInStock(Builder $query): Builder
    {
        return $query->where('qty', '>', 0);
    }

    public function scopeExpired(Builder $query): Builder
    {
        return $query->whereDate('expiry_date', '<', now()->toDateString());
    }

    public function scopeExpiringWithin(Builder $query, int $days = self::EXPIRING_SOON_DAYS): Builder
    {
        return $query->whereDate('expiry_date', '>=', now()->toDateString())
            ->whereDate('expiry_date', '<=', now()->addDays($days)->toDateString());
    }

    /** First-expiry-first-out: the order batches should be dispensed in. */
    public function scopeFefo(Builder $query): Builder
    {
        return $query->orderBy('expiry_date')->orderBy('id');
    }

    /**
     * Computed expiry alerts for one tenant: the batches that need
     * action (still in stock), worst first, plus headline counts.
     * Used by the batches page; nothing is persisted.
     */
    public static function expiryAlertsFor(Tenant $tenant): array
    {
        $inStock = $tenant->productBatches()->inStock();

        $expired = (clone $inStock)->expired()->with('product')->fefo()->get();
        $expiringSoon = (clone $inStock)->expiringWithin()->with('product')->fefo()->get();

        return [
            'expired' => $expired,
            'expiring_soon' => $expiringSoon,
            'expired_count' => $expired->count(),
            'expiring_soon_count' => $expiringSoon->count(),
            'expiring_30_count' => $expiringSoon
                ->filter(fn ($batch) => $batch->days_to_expiry <= 30)->count(),
            'expired_value' => (float) $expired->sum(fn ($batch) => $batch->stock_value),
            'expiring_soon_value' => (float) $expiringSoon->sum(fn ($batch) => $batch->stock_value),
        ];
    }
}
