<?php
namespace App\Models;
use App\Models\Concerns\BelongsToSite;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
/** Security audit/alert row (failed webhook signatures, token abuse, ...). */
class SecurityEvent extends Model
{
    use BelongsToSite, HasFactory;
    public const SEVERITIES=['info'=>'اطلاع','warning'=>'هشدار','critical'=>'بحرانی'];
    protected $fillable=['site_id','user_id','type','severity','ip_address','user_agent','path','context','alerted_at','acknowledged_at','acknowledged_by'];
    protected $casts=['context'=>'array','alerted_at'=>'datetime','acknowledged_at'=>'datetime'];
    protected $hidden=['user_agent','context'];
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function acknowledger(): BelongsTo { return $this->belongsTo(User::class,'acknowledged_by'); }
    public function scopeOpen(Builder $q): Builder { return $q->whereNull('acknowledged_at')->latest('id'); }
}
