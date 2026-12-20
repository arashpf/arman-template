<?php
namespace App\Models;
use App\Models\Concerns\BelongsToSite;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
class EmailTemplate extends Model
{
    use BelongsToSite;
    public const KEYS = [
        'order_paid' => 'پرداخت سفارش', 'quote_received' => 'دریافت استعلام',
        'booking_received' => 'دریافت رزرو', 'lead_created' => 'لید جدید (اعلان مدیر)',
    ];
    protected $fillable = ['site_id', 'key', 'locale', 'subject', 'body', 'variables', 'is_active'];
    protected $casts = ['variables' => 'array', 'is_active' => 'boolean'];
    public function scopeActive(Builder $q): Builder { return $q->where('is_active', true); }
}
