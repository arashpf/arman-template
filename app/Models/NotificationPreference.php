<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
/** Per-user channel/topic opt-out (v8); topic '*' covers all topics. */
class NotificationPreference extends Model
{
    protected $fillable = ['user_id','channel','topic','enabled'];
    protected $casts = ['enabled'=>'boolean'];
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
}
