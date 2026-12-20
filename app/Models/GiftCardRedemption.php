<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Audit row for one gift-card spend (written by GiftCardService only). */
class GiftCardRedemption extends Model
{
    protected $fillable = [
        'gift_card_id', 'order_id', 'user_id', 'amount', 'balance_after', 'reference', 'refunded_at',
    ];
    protected $casts = [
        'gift_card_id' => 'integer', 'order_id' => 'integer', 'user_id' => 'integer',
        'amount' => 'integer', 'balance_after' => 'integer', 'refunded_at' => 'datetime',
    ];

    public function giftCard(): BelongsTo { return $this->belongsTo(GiftCard::class); }
    public function order(): BelongsTo { return $this->belongsTo(Order::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
}
