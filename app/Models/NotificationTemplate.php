<?php
namespace App\Models;
use App\Models\Concerns\BelongsToSite;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
/** Unified notification template per channel (v8); {{ variable }} syntax. */
class NotificationTemplate extends Model
{
    use BelongsToSite;
    public const CHANNELS = ['sms'=>'پیامک','email'=>'ایمیل','panel'=>'داخل پنل','push'=>'Web Push'];
    protected $fillable = ['site_id','key','channel','subject','body','is_active'];
    protected $casts = ['is_active'=>'boolean'];
    public function scopeActive(Builder $q): Builder { return $q->where('is_active', true); }
}
