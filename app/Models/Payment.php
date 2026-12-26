<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Payment extends Model {
 protected $fillable=['tenant_id','order_id','invoice_id','customer_id','user_id','amount','method','reference','notes','status'];
 protected $casts=['amount'=>'float'];
 public function order(){return $this->belongsTo(Order::class);}
 public function invoice(){return $this->belongsTo(Invoice::class);}
 public function customer(){return $this->belongsTo(Customer::class);}
 public function user(){return $this->belongsTo(User::class);}
 public function scopeCompleted($q){return $q->where('status','completed');}
}
