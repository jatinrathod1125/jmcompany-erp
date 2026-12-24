<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AppNotification extends Model
{
    protected $fillable = ['tenant_id', 'type', 'ref_key', 'title', 'message', 'url', 'read_at'];
    protected $casts = ['read_at' => 'datetime'];

    public function tenant() { return $this->belongsTo(Tenant::class); }
    public function getIsReadAttribute(): bool { return ! is_null($this->read_at); }
}
