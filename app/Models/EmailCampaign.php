<?php
namespace App\Models;
use App\Models\Concerns\BelongsToSite;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
/** Arman v5 growth layer model. */
class EmailCampaign extends Model
{
    use BelongsToSite;
    public const STATUSES=['draft'=>'پیش‌نویس','queued'=>'در صف ارسال','sending'=>'در حال ارسال','sent'=>'ارسال شد','failed'=>'ناموفق','cancelled'=>'لغوشده'];
    public const AUDIENCES=['subscribers'=>'مشترکان خبرنامه تأییدشده','leads'=>'لیدها','both'=>'هر دو'];
    protected $fillable = ['site_id','name','subject','body','body_html','segment','status','recipients_count','sent_count','failed_count','opens_count','clicks_count','scheduled_at','sent_at','created_by'];
    protected $casts = ['segment'=>'array','scheduled_at'=>'datetime','sent_at'=>'datetime','recipients_count'=>'integer','sent_count'=>'integer','failed_count'=>'integer','opens_count'=>'integer','clicks_count'=>'integer'];
    public function recipients(): HasMany { return $this->hasMany(EmailCampaignRecipient::class,'campaign_id'); }
    public function statusLabel(): string { return self::STATUSES[$this->status] ?? (string)$this->status; }
}
