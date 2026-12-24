<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Customer extends Model
{
    protected $fillable = ['tenant_id','name','phone','email','address','birthday','group_name','tags','loyalty_points','notes','total_orders','total_spent'];

    protected $casts = ['birthday' => 'date'];
    public function orders() { return $this->hasMany(Order::class); }
    public function invoices() { return $this->hasMany(Invoice::class); }
    public function payments() { return $this->hasMany(Payment::class); }
    public function loyaltyTransactions() { return $this->hasMany(LoyaltyTransaction::class)->latest(); }
    // udhar = unpaid invoice balance
    public function dueAmount(): float { return (float) $this->invoices()->whereIn('status',['unpaid','partial'])->get()->sum(fn($i)=>$i->dueAmount()); }
}
