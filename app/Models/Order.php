<?php
namespace App\Models;
use App\Support\Commerce;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
class Order extends Model
{
    /**
     * Built-in statuses. Custom labels/extra statuses come from the
     * commerce_order_statuses setting via Order::statuses().
     */
    public const STATUSES = Commerce::DEFAULT_ORDER_STATUSES;

    protected $fillable = [
        'user_id','site_id','number','status','customer_name','customer_email',
        'customer_phone','company','economic_code','city','postal_code',
        'address','note','checkout_fields','subtotal','discount_total',
        'shipping_total','tax_total','total','coupon_code','shipping_method_id',
        'payment_method','paid_amount','deposit_amount','internal_note',
        'invoice_token','fulfillment_applied_at','paid_at',
        // V5 payment split (wallet / gift card / loyalty)
        'wallet_amount','gift_card_amount','gift_card_code',
        'loyalty_points_used','loyalty_discount_amount','loyalty_points_earned',
        // V6 commerce edges
        'idempotency_key','invoice_number','purpose','purpose_id',
        'refund_amount','refunded_at','cancelled_at',
    ];
    protected $casts = [
        'subtotal'=>'integer','discount_total'=>'integer','shipping_total'=>'integer',
        'tax_total'=>'integer','total'=>'integer','checkout_fields'=>'array',
        'paid_amount'=>'integer','deposit_amount'=>'integer',
        'fulfillment_applied_at'=>'datetime','paid_at'=>'datetime',
        'wallet_amount'=>'integer','gift_card_amount'=>'integer',
        'loyalty_points_used'=>'integer','loyalty_discount_amount'=>'integer',
        'loyalty_points_earned'=>'integer','refund_amount'=>'integer',
        'purpose_id'=>'integer','refunded_at'=>'datetime','cancelled_at'=>'datetime',
    ];
    /** Never expose the invoice token or internal notes via serialization. */
    protected $hidden = ['invoice_token','internal_note','idempotency_key'];

    public function items(): HasMany { return $this->hasMany(OrderItem::class); }
    public function payments(): HasMany { return $this->hasMany(Payment::class)->latest('id'); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function shippingMethod(): BelongsTo { return $this->belongsTo(ShippingMethod::class); }
    public function statusHistories(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->latest('id');
    }
    public function installments(): HasMany
    {
        return $this->hasMany(Installment::class)->orderBy('sequence');
    }
    public function couponUsages(): HasMany { return $this->hasMany(CouponUsage::class); }

    /** @return array<string,string> status key => label (custom + defaults) */
    public static function statuses(): array
    {
        return Commerce::orderStatuses();
    }

    public function statusLabel(): string
    {
        return self::statuses()[$this->status] ?? (string) $this->status;
    }

    /**
     * Fully paid: paid_amount covers the total, or paid_at was stamped.
     * paid_at is only set on full payment (deposit/installment first
     * payments leave it null), except legacy v3 rows where it is the marker.
     */
    public function isPaid(): bool
    {
        if ($this->paid_at !== null) return true;
        return (int) $this->total <= 0 || (int) $this->paid_amount >= (int) $this->total;
    }

    public function isPartiallyPaid(): bool
    {
        return !$this->isPaid() && (int) $this->paid_amount > 0;
    }

    public function balanceDue(): int
    {
        // Legacy paid rows may have paid_at with paid_amount still 0.
        if ($this->paid_at !== null && (int) $this->paid_amount === 0) return 0;
        return max(0, (int) $this->total - (int) $this->paid_amount);
    }

    /** Amount still due to reach the agreed deposit (0 when covered). */
    public function depositDue(): int
    {
        return max(0, (int) $this->deposit_amount - (int) $this->paid_amount);
    }

    public function nextInstallment(): ?Installment
    {
        if (!Schema::hasTable('installments')) return null;
        return $this->installments()->unpaid()->first();
    }

    /** Generate (and persist) the guest invoice token when missing. */
    public function ensureInvoiceToken(): string
    {
        if (empty($this->invoice_token)) {
            $this->forceFill(['invoice_token' => Str::random(48)])->saveQuietly();
        }
        return (string) $this->invoice_token;
    }

    public function hasValidInvoiceToken(?string $token): bool
    {
        return $token !== null && $token !== '' && !empty($this->invoice_token)
            && hash_equals((string) $this->invoice_token, $token);
    }

    /** Append a status-history row when the table exists. */
    public function recordStatusHistory(?string $from, string $to, ?string $note = null, ?int $userId = null): void
    {
        if (!Schema::hasTable('order_status_histories')) return;
        $this->statusHistories()->create([
            'from_status' => $from, 'to_status' => $to,
            'note' => $note, 'user_id' => $userId,
        ]);
    }

    protected static function booted(): void
    {
        static::creating(function (Order $order): void {
            if (empty($order->invoice_token) && Schema::hasColumn('orders', 'invoice_token')) {
                $order->invoice_token = Str::random(48);
            }
        });
        static::created(function (Order $order): void {
            $order->recordStatusHistory(null, (string) $order->status, 'ثبت سفارش');
        });
    }
}
