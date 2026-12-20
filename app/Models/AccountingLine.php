<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
/** One debit OR credit line of a journal entry (v8), integer تومان. */
class AccountingLine extends Model
{
    protected $fillable = ['accounting_entry_id','accounting_account_id','debit','credit','memo'];
    protected $casts = ['debit'=>'integer','credit'=>'integer'];
    public function entry(): BelongsTo { return $this->belongsTo(AccountingEntry::class, 'accounting_entry_id'); }
    public function account(): BelongsTo { return $this->belongsTo(AccountingAccount::class, 'accounting_account_id'); }
}
