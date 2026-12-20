<?php
namespace App\Models;
use App\Models\Concerns\BelongsToSite;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
/** Arman v5 growth layer model. */
class BookingService extends Model
{
    use BelongsToSite;
    public const WEEKDAYS=['sat'=>'شنبه','sun'=>'یکشنبه','mon'=>'دوشنبه','tue'=>'سه‌شنبه','wed'=>'چهارشنبه','thu'=>'پنجشنبه','fri'=>'جمعه'];
    protected $fillable = ['site_id','provider_id','title','description','duration_minutes','price','capacity','availability','is_active','sort_order'];
    protected $casts = ['duration_minutes'=>'integer','price'=>'integer','capacity'=>'integer','is_active'=>'boolean','sort_order'=>'integer'];
    /** Panel KeyValue stores window lists as JSON strings; normalise to arrays. */
    protected function availability(): \Illuminate\Database\Eloquent\Casts\Attribute
    {
        return \Illuminate\Database\Eloquent\Casts\Attribute::make(
            get: function ($value): ?array {
                $decoded = is_string($value) ? json_decode($value, true) : $value;
                if (!is_array($decoded)) return null;
                foreach ($decoded as $day => $windows) {
                    if (is_string($windows)) $decoded[$day] = json_decode($windows, true) ?: [];
                }
                return $decoded;
            },
            set: fn ($value) => ['availability' => $value === null ? null : json_encode(is_string($value) ? (json_decode($value, true) ?: []) : $value, JSON_UNESCAPED_UNICODE)],
        );
    }
    public function provider(): BelongsTo { return $this->belongsTo(BookingProvider::class,'provider_id'); }
    public function bookings(): HasMany { return $this->hasMany(CalendarBooking::class,'booking_service_id'); }
    public function scopeActive(Builder $q): Builder { return $q->where('is_active',true)->orderBy('sort_order')->orderBy('id'); }
}
