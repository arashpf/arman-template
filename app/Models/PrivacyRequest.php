<?php
namespace App\Models;
use App\Models\Concerns\BelongsToSite;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
/** Customer export/delete request audit row (v8). */
class PrivacyRequest extends Model
{
    use BelongsToSite;
    public const TYPES = ['export'=>'خروجی داده','delete'=>'حذف داده'];
    public const STATUSES = ['pending'=>'در انتظار','processing'=>'در حال انجام','done'=>'انجام شد','rejected'=>'رد شد'];
    protected $fillable = ['site_id','user_id','type','status','note','processed_at','processed_by'];
    protected $casts = ['processed_at'=>'datetime'];
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
}
