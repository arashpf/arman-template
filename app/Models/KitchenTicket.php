<?php
namespace App\Models;
use App\Models\Concerns\BelongsToSite;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
/** Kitchen display ticket, usually created from a TableOrder (unique link). */
class KitchenTicket extends Model
{
    use BelongsToSite, HasFactory;
    public const STATUSES=['queued'=>'در صف','preparing'=>'در حال آماده‌سازی','ready'=>'آماده','served'=>'سرو شد','cancelled'=>'لغوشده'];
    public const STATIONS=['kitchen'=>'آشپزخانه','grill'=>'گریل','cold'=>'سرد','bar'=>'بار / نوشیدنی','dessert'=>'دسر'];
    protected $fillable=['site_id','table_order_id','number','station','status','items_snapshot','priority','note','queued_at','started_at','ready_at','served_at'];
    protected $casts=['items_snapshot'=>'array','priority'=>'integer','queued_at'=>'datetime','started_at'=>'datetime','ready_at'=>'datetime','served_at'=>'datetime'];
    public function tableOrder(): BelongsTo { return $this->belongsTo(TableOrder::class); }
    public function scopeOpen(Builder $q): Builder { return $q->whereIn('status',['queued','preparing','ready'])->orderByDesc('priority')->orderBy('queued_at'); }
    public function statusLabel(): string { return self::STATUSES[$this->status] ?? (string)$this->status; }
}
