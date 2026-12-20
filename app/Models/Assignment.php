<?php
namespace App\Models;
use App\Models\Concerns\BelongsToSite;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
class Assignment extends Model
{
    use BelongsToSite;
    protected $fillable=['site_id','course_id','learning_path_id','title','description','due_at','max_score','is_published'];
    protected $casts=['due_at'=>'datetime','max_score'=>'integer','is_published'=>'boolean'];
    public function course(): BelongsTo { return $this->belongsTo(Course::class); }
    public function learningPath(): BelongsTo { return $this->belongsTo(LearningPath::class); }
    public function submissions(): HasMany { return $this->hasMany(AssignmentSubmission::class)->latest('id'); }
    public function scopePublished(Builder $q): Builder { return $q->where('is_published',true)->orderBy('due_at'); }
    public function isOpen(): bool { return $this->is_published && ($this->due_at===null || $this->due_at->isFuture()); }
}
