<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Prescription extends Model
{
    public const STATUSES = ['pending', 'ready', 'dispensed', 'cancelled'];

    /** Allowed status moves; dispensed/cancelled are terminal. */
    public const TRANSITIONS = [
        'pending' => ['ready', 'dispensed', 'cancelled'],
        'ready' => ['pending', 'dispensed', 'cancelled'],
        'dispensed' => [],
        'cancelled' => [],
    ];

    protected $fillable = [
        'tenant_id', 'customer_id', 'user_id', 'prescription_no',
        'patient_name', 'patient_phone', 'patient_age', 'patient_gender',
        'doctor_name', 'doctor_reg_no', 'prescribed_on', 'file_path',
        'status', 'notes', 'dispensed_at',
    ];

    protected $casts = [
        'patient_age' => 'integer',
        'prescribed_on' => 'date',
        'dispensed_at' => 'datetime',
    ];

    public function tenant() { return $this->belongsTo(Tenant::class); }
    public function customer() { return $this->belongsTo(Customer::class); }
    public function user() { return $this->belongsTo(User::class); }
    public function items() { return $this->hasMany(PrescriptionItem::class); }

    public function canTransitionTo(string $status): bool
    {
        return in_array($status, self::TRANSITIONS[$this->status] ?? [], true);
    }

    /** Sum of the medicine lines (qty x snapshot price). */
    public function getTotalAttribute(): float
    {
        return (float) $this->items->sum(fn ($item) => $item->total);
    }

    // the scan lives on the public disk (prescriptions/...), same
    // convention as tenant logos and product images
    public function getFileUrlAttribute(): ?string
    {
        if (! $this->file_path) return null;
        if (str_starts_with($this->file_path, 'http')) return $this->file_path;

        return asset('storage/' . $this->file_path);
    }

    public function getFileIsPdfAttribute(): bool
    {
        return $this->file_path
            && str_ends_with(strtolower($this->file_path), '.pdf');
    }
}
