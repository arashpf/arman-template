<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class WebhookDelivery extends Model
{
    public const STATUSES = ['pending' => 'در انتظار', 'delivered' => 'تحویل شد', 'failed' => 'ناموفق'];
    protected $fillable = [
        'webhook_id', 'event', 'payload', 'status', 'attempts',
        'response_code', 'response_body', 'error', 'delivered_at', 'next_retry_at',
    ];
    protected $casts = [
        'payload' => 'array', 'attempts' => 'integer', 'response_code' => 'integer',
        'delivered_at' => 'datetime', 'next_retry_at' => 'datetime',
    ];
    public function webhook(): BelongsTo { return $this->belongsTo(Webhook::class); }
}
