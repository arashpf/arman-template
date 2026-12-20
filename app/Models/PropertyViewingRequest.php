<?php
namespace App\Models;
use App\Models\Concerns\BelongsToSite;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class PropertyViewingRequest extends Model
{
    use BelongsToSite;
    public const STATUSES=['new'=>'جدید','confirmed'=>'تأییدشده','done'=>'انجام‌شده','cancelled'=>'لغوشده'];
    protected $fillable=['site_id','property_id','user_id','name','phone','email','preferred_at','status','note','ip_address'];
    protected $casts=['preferred_at'=>'datetime'];
    protected $hidden=['ip_address'];
    public function property(): BelongsTo { return $this->belongsTo(Property::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function statusLabel(): string { return self::STATUSES[$this->status] ?? (string)$this->status; }
}
