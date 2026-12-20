<?php
namespace App\Models;
use App\Models\Concerns\BelongsToSite;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
/** Digital product license. Only the SHA-256 hash of the key is stored. */
class DigitalLicense extends Model
{
    use BelongsToSite;
    public const STATUSES=['active'=>'فعال','revoked'=>'باطل‌شده','expired'=>'منقضی'];
    protected $fillable=['site_id','product_id','order_id','user_id','key_hash','key_prefix','status','max_activations','activations_count','activations','expires_at','revoked_at'];
    protected $casts=['max_activations'=>'integer','activations_count'=>'integer','activations'=>'array','expires_at'=>'datetime','revoked_at'=>'datetime'];
    protected $hidden=['key_hash','activations'];
    public function product(): BelongsTo { return $this->belongsTo(Product::class); }
    public function order(): BelongsTo { return $this->belongsTo(Order::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function isUsable(): bool
    {
        return $this->status==='active' && ($this->expires_at===null || $this->expires_at->isFuture());
    }
    public function statusLabel(): string { return self::STATUSES[$this->status] ?? (string)$this->status; }
}
