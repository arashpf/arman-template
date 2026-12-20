<?php
namespace App\Models;
use App\Models\Concerns\BelongsToSite;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
/** Arman v5 growth layer model. */
class AiDraft extends Model
{
    use BelongsToSite;
    public const TYPES=['article'=>'پیش‌نویس مقاله','product_description'=>'توضیح محصول','seo_meta'=>'متای سئو'];
    public const STATUSES=['pending'=>'در انتظار تأیید انسان','approved'=>'تأییدشده','rejected'=>'ردشده','applied'=>'اعمال‌شده'];
    protected $fillable = ['site_id','type','title','body','meta_title','meta_description','prompt','model','status','created_by','reviewed_by','reviewed_at','applied_type','applied_id'];
    protected $casts = ['reviewed_at'=>'datetime','applied_id'=>'integer'];
    public function creator(): BelongsTo { return $this->belongsTo(User::class,'created_by'); }
    public function statusLabel(): string { return self::STATUSES[$this->status] ?? (string)$this->status; }
}
