<?php
namespace App\Models;
use App\Models\Concerns\BelongsToSite;
use Illuminate\Database\Eloquent\Model;
class BookingRequest extends Model
{
    use BelongsToSite;
    public const STATUSES = ['new'=>'جدید','confirmed'=>'تأییدشده','done'=>'انجام‌شده','cancelled'=>'لغوشده'];
    protected $fillable = ['site_id','name','phone','email','service','preferred_date','preferred_time','guests','message','status','admin_note','ip_address'];
    protected $casts = ['preferred_date'=>'date','guests'=>'integer'];
    public function statusLabel(): string { return self::STATUSES[$this->status] ?? $this->status; }
}
