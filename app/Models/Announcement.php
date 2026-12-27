<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Announcement extends Model {
    protected $fillable=['created_by','title','body','audience','audience_value','starts_at','ends_at','is_active'];
    protected $casts=['starts_at'=>'datetime','ends_at'=>'datetime','is_active'=>'boolean'];
    public function creator(){return $this->belongsTo(User::class,'created_by');}
    public function scopeLive($q){return $q->where('is_active',true)->where(fn($x)=>$x->whereNull('starts_at')->orWhere('starts_at','<=',now()))->where(fn($x)=>$x->whereNull('ends_at')->orWhere('ends_at','>=',now()));}
    public function matches(Tenant $tenant): bool {
        return match($this->audience){
            'plan'=> $tenant->plan?->slug===$this->audience_value,
            'business_type'=> $tenant->business_type===$this->audience_value,
            'tenant'=> $tenant->slug===$this->audience_value,
            default=>true,
        };
    }
    /** live announcements for one tenant (banner in tenant layout) */
    public static function forTenant(Tenant $tenant){
        try { return static::live()->latest()->get()->filter(fn($a)=>$a->matches($tenant))->values(); }
        catch (\Throwable) { return collect(); }
    }
}
