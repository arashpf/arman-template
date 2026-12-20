<?php
namespace App\Models;
use App\Models\Concerns\BelongsToSite;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
/** Notification delivery log (v8); recipient stored hashed + masked only. */
class NotificationLog extends Model
{
    use BelongsToSite;
    public const STATUSES = ['sent'=>'ارسال شد','failed'=>'ناموفق','skipped'=>'رد شد','rate_limited'=>'محدودیت نرخ','opted_out'=>'خاموش توسط کاربر'];
    protected $fillable = ['site_id','user_id','channel','topic','recipient_hash','recipient_hint','status','provider','error','meta'];
    protected $casts = ['meta'=>'array'];
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
}
