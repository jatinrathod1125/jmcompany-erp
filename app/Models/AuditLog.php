<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class AuditLog extends Model {
    protected $fillable=['actor_id','tenant_id','action','description','ip_address','user_agent','meta'];
    protected $casts=['meta'=>'array'];
    public function actor(){return $this->belongsTo(User::class,'actor_id');}
    public function tenant(){return $this->belongsTo(Tenant::class);}
    public static function record(string $action, ?string $description=null, ?Tenant $tenant=null, array $meta=[]): void {
        try {
            static::create(['actor_id'=>auth()->id(),'tenant_id'=>$tenant?->id,'action'=>$action,
                'description'=>$description,'ip_address'=>request()?->ip(),
                'user_agent'=>substr((string)request()?->userAgent(),0,255),'meta'=>$meta ?: null]);
        } catch (\Throwable) { /* audit must never break the action */ }
    }
}
