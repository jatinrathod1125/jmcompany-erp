<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class SubscriptionPayment extends Model {
    protected $fillable=['tenant_id','plan_id','amount','discount','status','method','reference','coupon_code','period_start','period_end','paid_at','refunded_at','notes'];
    protected $casts=['amount'=>'float','discount'=>'float','period_start'=>'date','period_end'=>'date','paid_at'=>'datetime','refunded_at'=>'datetime'];
    public function tenant(){return $this->belongsTo(Tenant::class);}
    public function plan(){return $this->belongsTo(Plan::class);}
    public function getInvoiceNoAttribute(): string { return 'JM-SUB-'.str_pad((string)$this->id,5,'0',STR_PAD_LEFT); }
}
