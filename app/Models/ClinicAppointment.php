<?php
namespace App\Models;
use App\Models\Concerns\BelongsToSite;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;
class ClinicAppointment extends Model
{
    use BelongsToSite;
    public const STATUSES=['pending'=>'در انتظار تأیید','confirmed'=>'تأییدشده','done'=>'انجام‌شده','cancelled'=>'لغوشده','no_show'=>'عدم حضور'];
    protected $fillable=['site_id','doctor_id','user_id','patient_name','patient_phone','patient_email','starts_at','ends_at','status','reason','note','cancel_token'];
    protected $casts=['starts_at'=>'datetime','ends_at'=>'datetime'];
    protected $hidden=['cancel_token','note'];
    protected static function booted(): void
    {
        static::creating(function (ClinicAppointment $a): void {
            if (empty($a->cancel_token)) $a->cancel_token = Str::random(48);
        });
    }
    public function doctor(): BelongsTo { return $this->belongsTo(Doctor::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function statusLabel(): string { return self::STATUSES[$this->status] ?? (string)$this->status; }
}
