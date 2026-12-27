<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Tenant extends Model
{
    protected $fillable = [
        'plan_id', 'name', 'slug', 'business_type', 'email', 'phone',
        'address', 'city', 'gst_number', 'logo', 'theme_color',
        'tax_percent', 'status', 'settings', 'setup_completed_at', 'trial_ends_at',
    ];

    protected $casts = [
        'settings' => 'array',
        'setup_completed_at' => 'datetime',
        'trial_ends_at' => 'datetime',
    ];

    public function plan()
    {
        return $this->belongsTo(Plan::class);
    }

    public function users()
    {
        return $this->hasMany(User::class);
    }

    public function owner()
    {
        return $this->hasOne(User::class)->where('role', 'owner');
    }

    public function activityLogs()
    {
        return $this->hasMany(ActivityLog::class)->latest();
    }

    public function salesSummaries()
    {
        return $this->hasMany(SalesSummary::class);
    }

    // ---- phase 2 relations ----
    public function categories() { return $this->hasMany(Category::class); }
    public function products() { return $this->hasMany(Product::class); }
    public function addons() { return $this->hasMany(Addon::class); }
    public function combos() { return $this->hasMany(Combo::class); }
    public function diningTables() { return $this->hasMany(DiningTable::class); }
    public function coupons() { return $this->hasMany(Coupon::class); }
    public function customers() { return $this->hasMany(Customer::class); }
    public function orders() { return $this->hasMany(Order::class); }
    // phase 3 relations
    public function payments() { return $this->hasMany(Payment::class); }
    public function invoices() { return $this->hasMany(Invoice::class); }
    public function creditNotes() { return $this->hasMany(CreditNote::class); }
    public function dayCloses() { return $this->hasMany(DayClose::class); }
    public function feedbacks() { return $this->hasMany(Feedback::class); }
    public function campaigns() { return $this->hasMany(Campaign::class); }
    // phase 4 relations
    public function suppliers() { return $this->hasMany(Supplier::class); }
    public function purchaseOrders() { return $this->hasMany(PurchaseOrder::class); }
    public function stockMovements() { return $this->hasMany(StockMovement::class); }
    public function wastageLogs() { return $this->hasMany(WastageLog::class); }
    public function stockTransfers() { return $this->hasMany(StockTransfer::class); }
    public function branchStocks() { return $this->hasMany(BranchStock::class); }
    public function attendances() { return $this->hasMany(Attendance::class); }
    public function shifts() { return $this->hasMany(Shift::class); }
    public function shiftAssignments() { return $this->hasMany(ShiftAssignment::class); }
    public function salaryAdvances() { return $this->hasMany(SalaryAdvance::class); }
    public function payrolls() { return $this->hasMany(Payroll::class); }
    // phase 5 relations
    public function appNotifications() { return $this->hasMany(AppNotification::class); }
    // super-admin relations
    public function subscriptionPayments() { return $this->hasMany(SubscriptionPayment::class)->latest(); }
    public function supportNotes() { return $this->hasMany(SupportNote::class)->latest(); }
    public function auditLogs() { return $this->hasMany(AuditLog::class)->latest(); }

    /** plan feature gating: trial counts as Growth (as promised on landing) */
    public function hasFeature(string $key): bool
    {
        if ($this->plan?->hasFeature($key)) return true;
        if ($this->trial_ends_at?->isFuture()) {
            return in_array($key, ['ai_import', 'crm', 'inventory', 'whatsapp'], true);
        }
        return false;
    }

    public function trialDaysLeft(): ?int
    {
        return $this->trial_ends_at ? (int) ceil(now()->diffInDays($this->trial_ends_at, false)) : null;
    }

    public function appointments(){return $this->hasMany(Appointment::class);}
    public function salonPackages(){return $this->hasMany(SalonPackage::class);}
    public function customerMemberships(){return $this->hasMany(CustomerMembership::class);}
    // pharmacy relations
    public function prescriptions() { return $this->hasMany(Prescription::class); }
    public function prescriptionItems() { return $this->hasMany(PrescriptionItem::class); }
    public function productBatches() { return $this->hasMany(ProductBatch::class); }
    // invoice design with sensible defaults (module 28)
    public function invoiceDesign(): array {
        $d = $this->settings['invoice'] ?? [];
        return [
            'template' => $d['template'] ?? $d['invoice_template'] ?? 'modern',
            'color' => $d['color'] ?? '#4f46e5',
            'show_logo' => $d['show_logo'] ?? true,
            'footer' => $d['footer'] ?? $d['invoice_footer'] ?? 'Thank you! Visit again 🙏',
            'show_gst' => $d['show_gst'] ?? true,
            'show_phone' => $d['show_phone'] ?? true,
        ];
    }

    // logo lives on the public disk (logos/...) and is served via
    // asset('storage/...'); legacy uploads/logos/... values from
    // before that change still resolve from public/ directly
    public function getLogoUrlAttribute(): ?string
    {
        if (! $this->logo) return null;
        if (str_starts_with($this->logo, 'http')) return $this->logo;
        if (str_starts_with($this->logo, 'uploads/') || str_starts_with($this->logo, 'images/')) return asset($this->logo);

        return asset('storage/' . $this->logo);
    }

    // theme_color is user input — only ever emit a validated hex value
    // into CSS, anything else falls back to the JM indigo accent
    public function themeColor(): string
    {
        $color = strtolower(trim((string) $this->theme_color));
        if (preg_match('/^#([0-9a-f]{3})$/', $color, $m)) {
            $color = '#' . $m[1][0] . $m[1][0] . $m[1][1] . $m[1][1] . $m[1][2] . $m[1][2];
        }

        return preg_match('/^#[0-9a-f]{6}$/', $color) ? $color : '#4f46e5';
    }

    // CSS custom properties for the tenant accent + derived shades,
    // consumed by the .tenant-themed overrides in resources/css/app.css
    public function themeCssVars(): string
    {
        [$r, $g, $b] = sscanf($this->themeColor(), '#%02x%02x%02x');
        $mix = function (int $target, float $amount) use ($r, $g, $b): string {
            $channel = fn (int $c) => (int) round($c + ($target - $c) * $amount);

            return sprintf('#%02x%02x%02x', $channel($r), $channel($g), $channel($b));
        };

        return implode(';', [
            '--accent:' . $this->themeColor(),
            '--accent-hover:' . $mix(0, 0.14),      // indigo-700-ish
            '--accent-strong:' . $mix(0, 0.26),     // indigo-800-ish text
            '--accent-soft:' . $mix(255, 0.92),     // indigo-50-ish tint
            '--accent-soft-2:' . $mix(255, 0.82),   // indigo-100/200-ish
            '--accent-mid:' . $mix(255, 0.35),      // indigo-300/400-ish
            "--accent-rgb:{$r} {$g} {$b}",
        ]);
    }

    public function getRouteKeyName()
    {
        return 'slug';
    }

    public function isSuspended(): bool
    {
        return $this->status === 'suspended';
    }

    // small helper so every module can log "what happened" in one line
    public function logActivity(string $action, ?string $description = null): void
    {
        $this->activityLogs()->create([
            'user_id' => auth()->id(),
            'action' => $action,
            'description' => $description,
        ]);
    }
}
