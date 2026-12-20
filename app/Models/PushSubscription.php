<?php
namespace App\Models;
use App\Models\Concerns\BelongsToSite;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
/** Browser Web Push subscription (v8); endpoint/keys encrypted + hidden. */
class PushSubscription extends Model
{
    use BelongsToSite;
    protected $fillable = ['site_id','user_id','endpoint_hash','endpoint','public_key','auth_secret','user_agent','last_used_at'];
    protected $casts = ['endpoint'=>'encrypted','public_key'=>'encrypted','auth_secret'=>'encrypted','last_used_at'=>'datetime'];
    protected $hidden = ['endpoint','public_key','auth_secret','endpoint_hash'];
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
}
