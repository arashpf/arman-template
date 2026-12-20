<?php
namespace App\Models;
use App\Models\Concerns\BelongsToSite;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
/** Journal entry (v8). reference = idempotency key; lines must balance. */
class AccountingEntry extends Model
{
    use BelongsToSite;
    public const STATUSES = ['posted'=>'ثبت‌شده','reversed'=>'برگشت‌خورده'];
    protected $fillable = ['site_id','reference','source_type','source_id','description','status','entry_date','created_by'];
    protected $casts = ['entry_date'=>'date','source_id'=>'integer'];
    public function lines(): HasMany { return $this->hasMany(AccountingLine::class); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
    public function totalDebit(): int { return (int) $this->lines->sum('debit'); }
    public function isBalanced(): bool
    {
        return $this->totalDebit() === (int) $this->lines->sum('credit') && $this->totalDebit() > 0;
    }
}
