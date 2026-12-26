<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Stock held at one named branch. The main store balance stays on
 * products.stock_qty; every other branch gets a row here.
 */
class BranchStock extends Model
{
    protected $fillable = ['tenant_id', 'product_id', 'branch', 'qty'];

    protected $casts = ['qty' => 'integer'];

    public function tenant() { return $this->belongsTo(Tenant::class); }
    public function product() { return $this->belongsTo(Product::class); }

    /** Branch names that mean "the main store" (products.stock_qty). */
    public static function isMainBranch(?string $branch): bool
    {
        return in_array(strtolower(trim((string) $branch)), [
            '', 'main', 'main store', 'store', 'head office', 'hq',
        ], true);
    }

    public static function normalizeBranch(?string $branch): string
    {
        return trim((string) $branch);
    }
}
