<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class LoyaltyTransaction extends Model {
 protected $fillable=['tenant_id','customer_id','points','reason'];
 public function customer(){return $this->belongsTo(Customer::class);}
}
