<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class SalonPackage extends Model{protected $fillable=['tenant_id','name','description','price','sessions','validity_days','services','is_active'];protected $casts=['services'=>'array','is_active'=>'boolean','price'=>'float'];public function memberships(){return $this->hasMany(CustomerMembership::class);}}
