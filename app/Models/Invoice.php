<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Invoice extends Model {
 protected $fillable=['tenant_id','order_id','customer_id','invoice_no','customer_name','customer_phone','customer_gst','items','subtotal','discount','tax','total','paid_amount','status','due_date','notes'];
 protected $casts=['items'=>'array','due_date'=>'date','subtotal'=>'float','discount'=>'float','tax'=>'float','total'=>'float','paid_amount'=>'float']; public function order(){return $this->belongsTo(Order::class);} public function customer(){return $this->belongsTo(Customer::class);} public function creditNotes(){return $this->hasMany(CreditNote::class);} public function dueAmount():float{return max(0,$this->total-$this->paid_amount);}
}
