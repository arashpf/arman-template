<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
/** Arman v5 growth layer model. */
class CourseEnrollment extends Model
{
    public const STATUSES = ['active'=>'فعال','pending_payment'=>'در انتظار پرداخت','cancelled'=>'لغوشده','revoked'=>'دسترسی قطع‌شده'];
    public const SOURCES = ['free'=>'رایگان','paid'=>'خرید آنلاین','offline'=>'پرداخت آفلاین','manual'=>'دسترسی دستی مدیر'];
    protected $fillable = ['course_id','user_id','name','email','phone','access_token','completed_lessons','progress_percent','completed_at','certificate_code','status','source','order_id','paid_at','granted_by'];
    protected $casts = ['completed_lessons'=>'array','progress_percent'=>'integer','completed_at'=>'datetime','paid_at'=>'datetime','order_id'=>'integer'];
    protected $hidden = ['access_token'];
    public function isActive(): bool { return ($this->status ?? 'active') === 'active'; }
    public function statusLabel(): string { return self::STATUSES[$this->status ?? 'active'] ?? (string) $this->status; }
    public function order(): BelongsTo { return $this->belongsTo(Order::class); }
    protected static function booted(): void
    {
        static::creating(function (CourseEnrollment $e): void {
            if (empty($e->access_token)) $e->access_token = \Illuminate\Support\Str::random(48);
        });
    }
    public function course(): BelongsTo { return $this->belongsTo(Course::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function attempts(): HasMany { return $this->hasMany(QuizAttempt::class,'enrollment_id'); }
    public function hasCompleted(int $lessonId): bool { return in_array($lessonId, array_map('intval',(array)$this->completed_lessons), true); }
}
