<?php
namespace App\Models;
use App\Models\Concerns\BelongsToSite;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
/** Arman v5 growth layer model. */
class RestaurantTable extends Model
{
    use BelongsToSite;
    protected $fillable = ['site_id','name','code','seats','is_active'];
    protected $casts = ['seats'=>'integer','is_active'=>'boolean'];
    protected static function booted(): void
    {
        static::creating(function (RestaurantTable $table): void {
            if (empty($table->code)) $table->code = 'T'.strtoupper(\Illuminate\Support\Str::random(8));
        });
    }
    public function orders(): HasMany { return $this->hasMany(TableOrder::class,'restaurant_table_id'); }
    public function menuUrl(): string { return url('/restaurant/table/'.$this->code); }
    /** Printable table QR, generated locally (same encoder as TOTP QR). */
    public function qrSvg(int $size = 260): string { return \App\Support\TotpQr::svg($this->menuUrl(), $size); }
}
