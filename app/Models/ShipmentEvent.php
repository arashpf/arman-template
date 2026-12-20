<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
/** Tracking event for a shipment (v8). */
class ShipmentEvent extends Model
{
    protected $fillable = ['shipment_id','status','note','location','occurred_at'];
    protected $casts = ['occurred_at'=>'datetime'];
    public function shipment(): BelongsTo { return $this->belongsTo(Shipment::class); }
}
