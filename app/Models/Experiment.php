<?php
namespace App\Models;
use App\Models\Concerns\BelongsToSite;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
/** A/B experiment (v8): variants [{key,label,weight,payload}]. */
class Experiment extends Model
{
    use BelongsToSite;
    public const KINDS = ['headline'=>'عنوان','button'=>'دکمه','landing'=>'صفحه فرود','other'=>'دیگر'];
    protected $fillable = ['site_id','key','name','kind','variants','is_active','starts_at','ends_at'];
    protected $casts = ['variants'=>'array','is_active'=>'boolean','starts_at'=>'datetime','ends_at'=>'datetime'];
    public function events(): HasMany { return $this->hasMany(ExperimentEvent::class); }
    public function scopeLive(Builder $q): Builder
    {
        return $q->where('is_active', true)
            ->where(fn ($w) => $w->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn ($w) => $w->whereNull('ends_at')->orWhere('ends_at', '>=', now()));
    }
    /** Normalized variant list with positive weights. */
    public function variantList(): array
    {
        $out = [];
        foreach ((array) $this->variants as $variant) {
            if (!is_array($variant) || empty($variant['key'])) continue;
            $out[] = [
                'key' => (string) $variant['key'],
                'label' => (string) ($variant['label'] ?? $variant['key']),
                'weight' => max(1, (int) ($variant['weight'] ?? 1)),
                'payload' => is_array($variant['payload'] ?? null) ? $variant['payload'] : [],
            ];
        }
        return $out;
    }
}
