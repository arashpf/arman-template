<?php
namespace App\Models;
use App\Models\Concerns\BelongsToSite;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
/** Received inbound webhook; unique (endpoint_id,event_id) is the replay guard. */
class InboundWebhookEvent extends Model
{
    use BelongsToSite;
    public const STATUSES=['received'=>'دریافت‌شده','processed'=>'پردازش‌شده','failed'=>'ناموفق','duplicate'=>'تکراری'];
    protected $fillable=['site_id','endpoint_id','event_id','event_type','payload','signature_valid','status','ip_address','processed_at'];
    protected $casts=['payload'=>'array','signature_valid'=>'boolean','processed_at'=>'datetime'];
    protected $hidden=['payload','ip_address'];
    public function endpoint(): BelongsTo { return $this->belongsTo(InboundWebhookEndpoint::class,'endpoint_id'); }
}
