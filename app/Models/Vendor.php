<?php
namespace App\Models;
use App\Models\Concerns\BelongsToSite;
use App\Models\Concerns\HasUniqueSlug;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
/** Arman v7 marketplace vendor (light multi-vendor). */
class Vendor extends Model
{
    use BelongsToSite, HasUniqueSlug, HasFactory;
    public const STATUSES=['pending'=>'در انتظار تأیید','active'=>'فعال','suspended'=>'معلق'];
    protected $fillable=['site_id','user_id','name','slug','email','phone','commission_percent','status','description','bank_account','is_featured','sort_order'];
    protected $casts=['commission_percent'=>'float','is_featured'=>'boolean','sort_order'=>'integer','bank_account'=>'encrypted'];
    protected $hidden=['bank_account'];
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function products(): HasMany { return $this->hasMany(Product::class); }
    public function commissions(): HasMany { return $this->hasMany(VendorCommission::class)->latest('id'); }
    public function payouts(): HasMany { return $this->hasMany(VendorPayout::class)->latest('id'); }
    public function isActive(): bool { return $this->status==='active'; }
    public function statusLabel(): string { return self::STATUSES[$this->status] ?? (string)$this->status; }
    public function getRouteKeyName(): string { return 'slug'; }
}
