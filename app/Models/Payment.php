<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Payment extends Model {
 protected $fillable=['tenant_id','order_id','customer_id','user_id','amount','method','reference','notes'];
 public function order(){return $this->belongsTo(Order::class);} public function customer(){return $this->belongsTo(Customer::class);} public function user(){return $this->belongsTo(User::class);}
}
