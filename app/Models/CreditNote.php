<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class CreditNote extends Model {
 protected $fillable=['tenant_id','invoice_id','order_id','credit_no','amount','method','reason'];
 public function invoice(){return $this->belongsTo(Invoice::class);}
}
