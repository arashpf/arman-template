<?php
namespace App\Models;
use App\Models\Concerns\BelongsToSite;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
/** A parcel for an order (v8). Mutate via ShipmentService. */
class Shipment extends Model
{
    use BelongsToSite;
    public const STATUSES = [
        'pending'=>'در انتظار آماده‌سازی','label_created'=>'برچسب صادر شد',
        'shipped'=>'تحویل پست/پیک','in_transit'=>'در مسیر',
        'out_for_delivery'=>'در حال تحویل','delivered'=>'تحویل شد',
        'returned'=>'برگشت خورد','cancelled'=>'لغوشده',
    ];
    protected $fillable = ['site_id','order_id','carrier','tracking_code','status','shipping_method_id','warehouse_id','shipped_at','delivered_at','meta'];
    protected $casts = ['shipped_at'=>'datetime','delivered_at'=>'datetime','meta'=>'array'];
    public function order(): BelongsTo { return $this->belongsTo(Order::class); }
    public function shippingMethod(): BelongsTo { return $this->belongsTo(ShippingMethod::class); }
    public function warehouse(): BelongsTo { return $this->belongsTo(Warehouse::class); }
    public function events(): HasMany { return $this->hasMany(ShipmentEvent::class)->latest('id'); }
    public function statusLabel(): string { return self::STATUSES[$this->status] ?? (string) $this->status; }
    public function trackingUrl(): ?string
    {
        if (!$this->tracking_code) return null;
        $template = config('arman.v8.shipping.tracking_urls.'.$this->carrier);
        return $template ? str_replace('{code}', urlencode((string) $this->tracking_code), (string) $template) : null;
    }
}
