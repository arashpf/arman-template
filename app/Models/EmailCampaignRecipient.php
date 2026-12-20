<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
/** Arman v5 growth layer model. */
class EmailCampaignRecipient extends Model
{
    protected $fillable = ['campaign_id','email','name','source','source_id','token','tracking_token','status','error','sent_at','opened_at','open_count','click_count','last_clicked_at'];
    protected $casts = ['sent_at'=>'datetime','opened_at'=>'datetime','last_clicked_at'=>'datetime','open_count'=>'integer','click_count'=>'integer'];
    protected $hidden = ['token','tracking_token'];
    protected static function booted(): void
    {
        static::creating(function (EmailCampaignRecipient $r): void {
            if (empty($r->token)) $r->token = \Illuminate\Support\Str::random(48);
            if (empty($r->tracking_token) && \Illuminate\Support\Facades\Schema::hasColumn('email_campaign_recipients','tracking_token')) $r->tracking_token = \Illuminate\Support\Str::random(48);
        });
    }
    public function campaign(): BelongsTo { return $this->belongsTo(EmailCampaign::class,'campaign_id'); }
}
