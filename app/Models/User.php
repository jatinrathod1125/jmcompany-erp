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
        'role', 'phone', 'is_super_admin', 'status', 'monthly_salary', 'joining_date', 'last_login_at', 'commission_percent',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_super_admin' => 'boolean', 'monthly_salary' => 'float', 'joining_date' => 'date', 'last_login_at' => 'datetime',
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

    // permission matrix lives in App\Support\Permissions
    public function hasPermission(string $permission): bool
    {
        return $this->is_super_admin
            || \App\Support\Permissions::can($this->role, $permission);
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

        if (! $this->tenant->setup_completed_at && $this->hasRole('owner')) {
            return route('tenant.setup', $this->tenant);
        }

        // kitchen staff land straight on the kitchen display
        return $this->hasRole('kitchen')
            ? route('tenant.kitchen', $this->tenant)
            : route('tenant.dashboard', $this->tenant);
    }
}
