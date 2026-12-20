<?php
namespace App\Models;
use App\Models\Concerns\BelongsToSite;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
/** One submission per student per assignment (unique index); resubmit updates. */
class AssignmentSubmission extends Model
{
    use BelongsToSite;
    public const STATUSES=['submitted'=>'ارسال‌شده','graded'=>'نمره‌خورده','returned'=>'برگشت‌خورده'];
    protected $fillable=['site_id','assignment_id','user_id','body','file_path','status','score','feedback','submitted_at','graded_at','graded_by'];
    protected $casts=['score'=>'float','submitted_at'=>'datetime','graded_at'=>'datetime'];
    protected $hidden=['file_path'];
    public function assignment(): BelongsTo { return $this->belongsTo(Assignment::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function grader(): BelongsTo { return $this->belongsTo(User::class,'graded_by'); }
    public function statusLabel(): string { return self::STATUSES[$this->status] ?? (string)$this->status; }
}
