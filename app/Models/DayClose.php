<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class DayClose extends Model {
 protected $fillable=['tenant_id','user_id','date','orders_count','total_sales','cash_sales','upi_sales','card_sales','refunds','expected_cash','actual_cash','difference','notes'];
 protected $casts=['date'=>'date'];
}
