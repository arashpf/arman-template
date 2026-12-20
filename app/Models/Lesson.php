<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
/** Arman v5 growth layer model. */
class Lesson extends Model
{
    protected $fillable = ['course_id','title','slug','body','video_url','duration_minutes','is_preview','is_published','sort_order','quiz'];
    protected $casts = ['quiz'=>'array','is_preview'=>'boolean','is_published'=>'boolean','sort_order'=>'integer','duration_minutes'=>'integer'];
    protected static function booted(): void
    {
        static::saving(function (Lesson $lesson): void {
            if (empty($lesson->slug)) $lesson->slug = \App\Support\Slugger::make($lesson->title, 'lesson');
        });
    }
    public function course(): BelongsTo { return $this->belongsTo(Course::class); }
    public function hasQuiz(): bool { return !empty($this->quiz); }
}
