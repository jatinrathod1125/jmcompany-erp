<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Lead extends Model {
    protected $fillable=['name','business_name','email','phone','business_type','city','message','status','source'];
    public const STATUSES=['new','contacted','demo_done','converted','lost'];
}
