<?php
namespace App\Models;
use App\Models\Concerns\BelongsToSite;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
/** Double-entry chart-of-accounts row (v8). Code unique per site. */
class AccountingAccount extends Model
{
    use BelongsToSite;
    public const TYPES = ['asset'=>'دارایی','liability'=>'بدهی','equity'=>'سرمایه','revenue'=>'درآمد','expense'=>'هزینه'];
    protected $fillable = ['site_id','code','name','type','is_active'];
    protected $casts = ['is_active'=>'boolean'];
    public function lines(): HasMany { return $this->hasMany(AccountingLine::class); }
    public function typeLabel(): string { return self::TYPES[$this->type] ?? (string) $this->type; }
}
