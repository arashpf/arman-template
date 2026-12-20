<?php
namespace App\Models;
use App\Models\Concerns\BelongsToSite;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
class Webhook extends Model
{
    use BelongsToSite;
    public const EVENTS = [
        'order.created' => 'سفارش جدید', 'order.paid' => 'سفارش پرداخت‌شده',
        'lead.created' => 'لید جدید', 'webhook.ping' => 'تست اتصال (ping)',
    ];
    protected $fillable = ['site_id', 'name', 'url', 'secret', 'events', 'is_active'];
    protected $hidden = ['secret'];
    protected $casts = [
        'events' => 'array', 'is_active' => 'boolean',
        // Encrypted at rest with APP_KEY; plaintext only in memory for signing.
        'secret' => 'encrypted', 'last_triggered_at' => 'datetime',
        'failure_count' => 'integer',
    ];
    public function deliveries(): HasMany
    {
        return $this->hasMany(WebhookDelivery::class)->latest();
    }
    public function subscribesTo(string $event): bool
    {
        $events = (array) $this->events;
        return $this->is_active && (in_array($event, $events, true) || in_array('*', $events, true));
    }
    public static function generateSecret(): string
    {
        return 'whsec_'.bin2hex(random_bytes(24));
    }
}
