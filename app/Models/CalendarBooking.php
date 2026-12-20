<?php
namespace App\Models;
use App\Models\Concerns\BelongsToSite;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
/** Arman v5 growth layer model. */
class CalendarBooking extends Model
{
    use BelongsToSite;
    public const STATUSES=['pending'=>'در انتظار تأیید','confirmed'=>'تأییدشده','cancelled'=>'لغوشده','done'=>'انجام‌شده','no_show'=>'عدم حضور'];
    protected $fillable = ['site_id','booking_service_id','provider_id','name','phone','email','date','start_time','end_time','status','cancel_token','note','admin_note'];
    protected $casts = ['date'=>'date'];
    protected static function booted(): void
    {
        static::creating(function (CalendarBooking $b): void {
            if (empty($b->cancel_token)) $b->cancel_token = \Illuminate\Support\Str::random(48);
        });
    }
    public function service(): BelongsTo { return $this->belongsTo(BookingService::class,'booking_service_id'); }
    public function provider(): BelongsTo { return $this->belongsTo(BookingProvider::class,'provider_id'); }
    public function statusLabel(): string { return self::STATUSES[$this->status] ?? (string)$this->status; }
}
