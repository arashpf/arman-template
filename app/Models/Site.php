<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
class Site extends Model
{
    use HasFactory;
    protected $fillable = ['name','domain','is_primary','is_active','settings'];
    protected $casts = ['is_primary'=>'boolean','is_active'=>'boolean','settings'=>'array'];
    /** Members with a per-site role in the site_user pivot (v5 multisite). */
    public function users(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(User::class, 'site_user')->withPivot('role')->withTimestamps();
    }
    public static function primary(): ?self
    {
        return static::where('is_primary', true)->where('is_active', true)->first()
            ?? static::where('is_active', true)->orderBy('id')->first();
    }
    public static function forDomain(?string $domain): ?self
    {
        if (!$domain) return static::primary();
        return static::where('domain', strtolower($domain))->where('is_active', true)->first()
            ?? static::primary();
    }
}
