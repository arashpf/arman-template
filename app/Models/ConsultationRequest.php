<?php
namespace App\Models;
use App\Models\Concerns\BelongsToSite;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
/** Arman v5 growth layer model. */
class ConsultationRequest extends Model
{
    use BelongsToSite;
    public const STATUSES=['new'=>'جدید','contacted'=>'تماس گرفته شد','scheduled'=>'زمان‌بندی شد','done'=>'انجام شد','cancelled'=>'لغوشده'];
    protected $fillable = ['site_id','name','phone','email','topic','preferred_time','message','showcase_item_id','status','admin_note'];
    protected $casts = ['showcase_item_id'=>'integer'];
    public function showcaseItem(): BelongsTo { return $this->belongsTo(ShowcaseItem::class,'showcase_item_id'); }
    public function statusLabel(): string { return self::STATUSES[$this->status] ?? (string)$this->status; }
}
