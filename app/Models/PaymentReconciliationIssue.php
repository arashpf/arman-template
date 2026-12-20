<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One payment/order mismatch found by PaymentReconciliationService::scan(). */
class PaymentReconciliationIssue extends Model
{
    public const TYPES = [
        'paid_amount_mismatch' => 'مغایرت مبلغ پرداخت‌شده با جمع پرداخت‌ها',
        'paid_without_payment' => 'سفارش پرداخت‌شده بدون پرداخت تأییدشده',
        'overpayment' => 'پرداخت بیش از مبلغ سفارش',
        'duplicate_authority' => 'شناسه تراکنش درگاهی تکراری',
        'stale_pending_payment' => 'پرداخت درگاهی معلق قدیمی',
        'confirmed_on_cancelled' => 'پرداخت تأییدشده روی سفارش لغو/برگشت‌خورده',
        'stock_shortage' => 'کمبود موجودی هنگام تأیید پرداخت',
        'gateway_refund_pending' => 'بازپرداخت درگاهی نیازمند اقدام دستی',
    ];
    public const STATUSES = ['open' => 'باز', 'resolved' => 'حل‌شده', 'ignored' => 'نادیده گرفته‌شده'];

    protected $fillable = [
        'site_id', 'order_id', 'payment_id', 'type', 'severity', 'fingerprint',
        'message', 'details', 'status', 'resolved_at', 'resolved_by',
    ];
    protected $casts = ['details' => 'array', 'resolved_at' => 'datetime'];

    public function order(): BelongsTo { return $this->belongsTo(Order::class); }
    public function payment(): BelongsTo { return $this->belongsTo(Payment::class); }
    public function typeLabel(): string { return self::TYPES[$this->type] ?? (string) $this->type; }
    public function statusLabel(): string { return self::STATUSES[$this->status] ?? (string) $this->status; }
}
