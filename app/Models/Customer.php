<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Customer extends Model
{
    protected $fillable = ['tenant_id','name','phone','address','total_orders','total_spent'];

    public function orders() { return $this->hasMany(Order::class); }
}
