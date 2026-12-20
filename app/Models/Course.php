<?php
namespace App\Models;
use App\Models\Concerns\BelongsToSite;
use App\Models\Concerns\HasUniqueSlug;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
/** Arman v5 growth layer model. */
class Course extends Model
{
    use BelongsToSite, HasUniqueSlug;
    public const LEVELS=['beginner'=>'مقدماتی','intermediate'=>'متوسط','advanced'=>'پیشرفته','all'=>'همه سطوح'];
    protected $fillable = ['site_id','title','slug','excerpt','description','instructor','level','price','pass_score','is_published','sort_order'];
    protected $casts = ['price'=>'integer','pass_score'=>'integer','is_published'=>'boolean','sort_order'=>'integer'];
    public function lessons(): HasMany { return $this->hasMany(Lesson::class)->orderBy('sort_order')->orderBy('id'); }
    public function enrollments(): HasMany { return $this->hasMany(CourseEnrollment::class); }
    public function scopePublished(Builder $q): Builder { return $q->where('is_published',true)->orderBy('sort_order')->orderByDesc('id'); }
    public function isFree(): bool { return (int) $this->price <= 0; }
    public function getRouteKeyName(): string { return 'slug'; }
}
