<?php
namespace App\Models;
use App\Models\Concerns\BelongsToSite;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
/** Arman v5 growth layer model. */
class AutomationRule extends Model
{
    use BelongsToSite;
    public const EVENTS=['lead.created'=>'لید جدید','cart.abandoned'=>'سبد رهاشده','order.paid'=>'سفارش پرداخت‌شده','booking.upcoming'=>'رزرو نزدیک'];
    public const ACTIONS=['create_task'=>'ساخت وظیفه پیگیری','send_email'=>'ارسال ایمیل قالب','tag_lead'=>'برچسب‌زدن لید','webhook'=>'ارسال وب‌هوک موجود'];
    protected $fillable = ['site_id','name','event','action','action_config','conditions','is_active','run_count','last_run_at'];
    protected $casts = ['action_config'=>'array','conditions'=>'array','is_active'=>'boolean','run_count'=>'integer','last_run_at'=>'datetime'];
    public function logs(): HasMany { return $this->hasMany(AutomationLog::class,'rule_id')->latest(); }
}
