<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
class PlatformSetting extends Model {
    protected $fillable=['key','value'];
    public static function get(string $key, $default=null){
        try { return Cache::remember('jm.platform.'.$key, 60, fn()=> static::where('key',$key)->value('value') ?? $default); }
        catch (\Throwable) { return $default; }
    }
    public static function put(string $key, $value): void {
        static::updateOrCreate(['key'=>$key],['value'=>is_bool($value)?($value?'1':'0'):$value]);
        Cache::forget('jm.platform.'.$key);
    }
    public static function maintenanceMode(): bool { return filter_var(static::get('maintenance_mode','0'), FILTER_VALIDATE_BOOLEAN); }
}
