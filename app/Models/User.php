<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'tenant_id', 'name', 'email', 'password',
        'role', 'phone', 'is_super_admin', 'status', 'monthly_salary', 'joining_date',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_super_admin' => 'boolean', 'monthly_salary' => 'float', 'joining_date' => 'date',
        ];
    }

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function hasRole(array|string $roles): bool
    {
        return in_array($this->role, (array) $roles, true);
    }

    // where should this user land after login?
    public function homeUrl(): string
    {
        if ($this->is_super_admin) {
            return route('admin.dashboard');
        }

        if (! $this->tenant) {
            return route('landing');
        }

        return $this->tenant->setup_completed_at
            ? route('tenant.dashboard', $this->tenant)
            : route('tenant.setup', $this->tenant);
    }
}
