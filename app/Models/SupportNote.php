<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class SupportNote extends Model {
    protected $fillable=['tenant_id','author_id','body'];
    public function tenant(){return $this->belongsTo(Tenant::class);}
    public function author(){return $this->belongsTo(User::class,'author_id');}
}
