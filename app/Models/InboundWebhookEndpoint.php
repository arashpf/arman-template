<?php
namespace App\Models;
use App\Models\Concerns\BelongsToSite;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
/** Inbound webhook receiver; secret is encrypted at rest, never serialized. */
class InboundWebhookEndpoint extends Model
{
    use BelongsToSite;
    protected $fillable=['site_id','name','slug','secret','events','is_active','last_received_at'];
    protected $casts=['secret'=>'encrypted','events'=>'array','is_active'=>'boolean','last_received_at'=>'datetime'];
    protected $hidden=['secret'];
    protected static function booted(): void
    {
        static::creating(function (InboundWebhookEndpoint $e): void {
            if (empty($e->secret)) $e->secret = self::generateSecret();
        });
    }
    public function eventsReceived(): HasMany { return $this->hasMany(InboundWebhookEvent::class,'endpoint_id')->latest('id'); }
    public function accepts(string $eventType): bool
    {
        $events = (array)($this->events ?? []);
        return $this->is_active && ($events===[] || in_array('*',$events,true) || in_array($eventType,$events,true));
    }
    public static function generateSecret(): string { return 'whsec_'.bin2hex(random_bytes(24)); }
    public function getRouteKeyName(): string { return 'slug'; }
}
