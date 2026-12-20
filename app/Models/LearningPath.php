<?php
namespace App\Models;
use App\Models\Concerns\BelongsToSite;
use App\Models\Concerns\HasUniqueSlug;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
/** Ordered bundle of courses (course_ids keeps the v5 Course model untouched). */
class LearningPath extends Model
{
    use BelongsToSite, HasUniqueSlug, HasFactory;
    protected $fillable=['site_id','title','slug','description','course_ids','level','is_published','sort_order'];
    protected $casts=['course_ids'=>'array','is_published'=>'boolean','sort_order'=>'integer'];
    public function assignments(): HasMany { return $this->hasMany(Assignment::class)->latest('id'); }
    public function scopePublished(Builder $q): Builder { return $q->where('is_published',true)->orderBy('sort_order')->orderByDesc('id'); }
    /** Courses in path order, published only. */
    public function courses(): \Illuminate\Database\Eloquent\Collection
    {
        $ids = array_values(array_filter(array_map('intval',(array)($this->course_ids ?? []))));
        if ($ids === []) return new \Illuminate\Database\Eloquent\Collection();
        return Course::published()->whereIn('id',$ids)->get()
            ->sortBy(fn (Course $c) => array_search($c->id,$ids,true))->values();
    }
    public function getRouteKeyName(): string { return 'slug'; }
}
