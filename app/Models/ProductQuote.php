<?php
namespace App\Models;
use App\Models\Concerns\BelongsToSite;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class ProductQuote extends Model
{
    use BelongsToSite;
    public const STATUSES = ['new'=>'جدید','reviewing'=>'در حال بررسی','quoted'=>'پیش‌فاکتور ارسال شد','won'=>'تبدیل به سفارش','lost'=>'بسته / ناموفق'];
    protected $fillable = ['product_id','site_id','name','company','phone','email','quantity','message','status','admin_note','ip_address'];
    protected $casts = ['quantity'=>'integer'];
    public function product(): BelongsTo { return $this->belongsTo(Product::class); }
    public function statusLabel(): string { return self::STATUSES[$this->status] ?? $this->status; }
}
