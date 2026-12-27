<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class PlatformCoupon extends Model {
    protected $fillable=['code','type','value','plan_slug','max_uses','used_count','expires_at','is_active'];
    protected $casts=['value'=>'float','expires_at'=>'date','is_active'=>'boolean'];
    public function discountFor(float $amount, ?string $planSlug=null): float {
        if(!$this->is_active || ($this->expires_at && $this->expires_at->isPast())) return 0;
        if($this->plan_slug && $planSlug && $this->plan_slug!==$planSlug) return 0;
        if($this->max_uses && $this->used_count>=$this->max_uses) return 0;
        $d=$this->type==='percent'? $amount*min(max($this->value,0),100)/100 : max($this->value,0);
        return round(min($d,$amount),2);
    }
    public static function findUsable(?string $code): ?self {
        return $code ? static::where('code',strtoupper(trim($code)))->first() : null;
    }
}
