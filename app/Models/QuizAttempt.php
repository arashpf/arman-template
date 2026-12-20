<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
/** Arman v5 growth layer model. */
class QuizAttempt extends Model
{
    protected $fillable = ['enrollment_id','lesson_id','answers','score_percent','passed'];
    protected $casts = ['answers'=>'array','score_percent'=>'integer','passed'=>'boolean'];
    public function enrollment(): BelongsTo { return $this->belongsTo(CourseEnrollment::class,'enrollment_id'); }
    public function lesson(): BelongsTo { return $this->belongsTo(Lesson::class); }
}
