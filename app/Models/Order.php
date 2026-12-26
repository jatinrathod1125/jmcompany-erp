<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $fillable = ['tenant_id','dining_table_id','customer_id','user_id','order_no','type','status','customer_name','customer_phone','delivery_address','subtotal','discount','coupon_code','tax','total','payment_method','paid_amount','split_payments','kot_no','notes','completed_at','loyalty_points_redeemed','loyalty_discount','loyalty_points_earned','effects_applied','stock_snapshot'];

    protected $casts = ['split_payments' => 'array', 'completed_at' => 'datetime',
        'subtotal' => 'float', 'discount' => 'float', 'tax' => 'float', 'total' => 'float',
        'paid_amount' => 'float', 'loyalty_discount' => 'float',
        'loyalty_points_redeemed' => 'integer', 'loyalty_points_earned' => 'integer',
        'effects_applied' => 'boolean', 'stock_snapshot' => 'array'];

    public function tenant() { return $this->belongsTo(Tenant::class); }

    public function items() { return $this->hasMany(OrderItem::class); }
    public function table() { return $this->belongsTo(DiningTable::class, 'dining_table_id'); }
    public function customer() { return $this->belongsTo(Customer::class); }
    public function payments(){return $this->hasMany(Payment::class);} public function invoice(){return $this->hasOne(Invoice::class);} public function dueAmount():float{return max(0,$this->total-($this->paid_amount??0));} public function cashier() { return $this->belongsTo(User::class, 'user_id'); }

    public function scopeToday($q) { return $q->whereDate('created_at', today()); }
    public function scopePaid($q) { return $q->whereIn('status', ['served', 'completed', 'ready', 'preparing', 'pending']); }
}
